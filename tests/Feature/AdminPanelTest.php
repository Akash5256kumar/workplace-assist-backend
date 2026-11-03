<?php

namespace Tests\Feature;

use App\Enums\RequestStatus;
use App\Enums\UserRole;
use App\Filament\Pages\Settings;
use App\Filament\Resources\Employees\Pages\CreateEmployee;
use App\Filament\Resources\OfficeAssistants\Pages\ListOfficeAssistants;
use App\Filament\Resources\RequestCategories\Pages\CreateRequestCategory;
use App\Models\AppNotification;
use App\Models\Department;
use App\Models\Designation;
use App\Models\EmployeeLocation;
use App\Models\OfficeSetting;
use App\Models\RequestCategory;
use App\Models\ServiceRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class AdminPanelTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $assistant;

    private User $employee;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->admin()->create();
        $this->assistant = User::factory()->designatedAssistant()->create(['name' => 'Rahul Mondal']);
        $this->employee = User::factory()->create(['name' => 'Akash Kumar']);
    }

    private function createRequest(): ServiceRequest
    {
        $id = $this->api($this->employee)->postJson('/api/v1/requests', [
            'categoryId' => $this->category()->id,
            'instructions' => 'Two cups',
            'quantity' => 2,
            'guestCount' => 3,
        ])->assertCreated()->json('data.id');
        $this->app['auth']->forgetGuards();

        return ServiceRequest::query()->findOrFail((int) $id);
    }

    public function test_only_active_admins_can_open_the_panel(): void
    {
        $this->get('/admin')->assertRedirect('/admin/login');
        $this->actingAs($this->employee)->get('/admin')->assertForbidden();
        $this->actingAs($this->assistant)->get('/admin')->assertForbidden();
        $this->actingAs($this->admin)->get('/admin')->assertOk()->assertSee('Today');
    }

    public function test_every_admin_page_renders(): void
    {
        $request = $this->createRequest();
        $this->api($this->assistant)->postJson("/api/v1/requests/{$request->id}/accept")->assertOk();
        $this->api($this->assistant)->postJson("/api/v1/requests/{$request->id}/messages", ['kind' => 'text', 'text' => 'আসছি'])->assertCreated();
        $this->app['auth']->forgetGuards();
        $this->flushHeaders();
        $this->actingAs($this->admin, 'web');

        foreach ([
            '/admin', '/admin/reports', '/admin/settings', '/admin/requests',
            '/admin/employees', '/admin/employees/create', "/admin/employees/{$this->employee->id}/edit",
            '/admin/office-assistants', "/admin/office-assistants/{$this->assistant->id}/edit",
            '/admin/request-categories', '/admin/quick-replies', '/admin/departments', '/admin/designations', '/admin/employee-locations',
        ] as $url) {
            $response = $this->get($url);
            $this->assertSame(200, $response->status(), "{$url} → {$response->status()} ".($response->headers->get('Location') ?? ''));
        }

        $this->get("/admin/requests/{$request->id}")
            ->assertOk()
            ->assertSee($request->request_number)
            ->assertSee('Akash Sir, ')
            ->assertSee('ne 2 tea ka request bheja hai')
            ->assertSee('Translation (EN)')
            ->assertSee('<audio', false);
    }

    public function test_admin_creates_an_employee(): void
    {
        $this->flushHeaders();
        $this->actingAs($this->admin, 'web');
        $location = EmployeeLocation::factory()->create(['floor' => '4', 'room' => 'Desk 9']);

        Livewire::test(CreateEmployee::class)
            ->fillForm([
                'name' => 'Ritika Sen',
                'employee_code' => 'SB-2001',
                'phone' => '9123456780',
                'preferred_language' => 'bn',
                'is_active' => true,
                'designation_id' => Designation::factory()->create()->id,
                'department_id' => Department::factory()->create()->id,
                'location_id' => $location->id,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $created = User::query()->where('phone', '9123456780')->firstOrFail();
        $this->assertSame(UserRole::Employee, $created->role);
        $this->assertTrue($created->hasLocation());
    }

    public function test_employee_phone_must_be_ten_digits_and_unique(): void
    {
        $this->flushHeaders();
        $this->actingAs($this->admin, 'web');

        Livewire::test(CreateEmployee::class)
            ->fillForm(['name' => 'X', 'employee_code' => 'SB-1', 'phone' => '12345'])
            ->call('create')
            ->assertHasFormErrors(['phone']);

        Livewire::test(CreateEmployee::class)
            ->fillForm(['name' => 'X', 'employee_code' => 'SB-2', 'phone' => $this->employee->phone])
            ->call('create')
            ->assertHasFormErrors(['phone' => 'unique']);
    }

    public function test_admin_creates_a_category_in_three_languages(): void
    {
        $this->flushHeaders();
        $this->actingAs($this->admin, 'web');

        Livewire::test(CreateRequestCategory::class)
            ->fillForm(['name' => ['en' => 'Snacks', 'bn' => 'জলখাবার', 'hi' => 'नाश्ता'], 'icon_key' => 'other', 'is_active' => true])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertSame('জলখাবার', RequestCategory::query()->where('icon_key', 'other')->latest('id')->first()->name['bn']);
    }

    public function test_designating_a_backup_moves_pending_requests_and_rings_them(): void
    {
        $pending = $this->createRequest();
        $backup = User::factory()->create(['role' => UserRole::OfficeAssistant, 'name' => 'Suman Roy', 'employee_code' => null, 'location_id' => null]);
        $this->flushHeaders();
        $this->actingAs($this->admin, 'web');

        Livewire::test(ListOfficeAssistants::class)
            ->callTableAction('designate', $backup)
            ->assertNotified();

        $this->assertSame($backup->id, $pending->refresh()->assistant_id);
        $this->assertSame(RequestStatus::Pending, $pending->status);
        $this->assertTrue($backup->refresh()->assistantSetting->is_designated);
        $this->assertFalse($this->assistant->refresh()->assistantSetting->is_designated);
        $this->assertTrue(AppNotification::query()->where('user_id', $backup->id)->where('type', 'new_request')->exists());

        // New requests now go to the backup.
        $this->travel(10)->seconds();
        $this->assertSame($backup->id, $this->createRequest()->assistant_id);
    }

    public function test_settings_are_saved(): void
    {
        $this->flushHeaders();
        $this->actingAs($this->admin, 'web');

        Livewire::test(Settings::class)
            ->fillForm(['office_name' => 'SolutionBowl Kolkata', 'support_contact' => 'Reception · 101'])
            ->call('save')
            ->assertNotified();

        $this->assertSame('SolutionBowl Kolkata', OfficeSetting::query()->where('key', 'office_name')->first()->value['value']);
    }
}
