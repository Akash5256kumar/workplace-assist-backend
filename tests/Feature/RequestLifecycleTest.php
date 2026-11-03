<?php

namespace Tests\Feature;

use App\Enums\Language;
use App\Models\AppNotification;
use App\Models\Device;
use App\Models\EmployeeLocation;
use App\Models\OfficeAssistantSetting;
use App\Models\RequestCategory;
use App\Models\ServiceRequest;
use App\Models\User;
use App\Services\Push\PushMessage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RequestLifecycleTest extends TestCase
{
    use RefreshDatabase;

    private User $employee;

    private User $assistant;

    protected function setUp(): void
    {
        parent::setUp();
        $this->assistant = User::factory()->designatedAssistant()->create(['name' => 'Rahul Mondal']);
        $this->employee = User::factory()->create([
            'name' => 'Akash Kumar',
            'location_id' => EmployeeLocation::factory()->create(['floor' => '1', 'room' => '2'])->id,
        ]);
        Device::query()->create(['user_id' => $this->assistant->id, 'token' => 'asst-android', 'platform' => 'android']);
    }

    /**
     * @return list<PushMessage>
     */
    private function pushesOfType(string $type): array
    {
        return array_values(array_map(
            fn (array $push) => $push['message'],
            array_filter($this->sentPushes, fn (array $push) => ($push['message']->data['type'] ?? null) === $type),
        ));
    }

    private function createRequest(array $body = [], ?string $key = null): ServiceRequest
    {
        $response = $this->api($this->employee)
            ->withHeaders($key ? ['Idempotency-Key' => $key] : [])
            ->postJson('/api/v1/requests', $body + ['categoryId' => $this->category()->id, 'instructions' => 'Two cups of tea.'])
            ->assertCreated();

        return ServiceRequest::query()->findOrFail((int) $response->json('data.id'));
    }

    public function test_employee_creates_a_request_assigned_to_the_designated_assistant(): void
    {
        $response = $this->api($this->employee)->postJson('/api/v1/requests', [
            'categoryId' => $this->category()->id,
            'instructions' => '  Two cups of tea.  ',
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.status', 'pending')
            ->assertJsonPath('data.assistantName', 'Rahul Mondal')
            ->assertJsonPath('data.instructions', 'Two cups of tea.')
            ->assertJsonPath('data.employee.name', 'Akash Kumar')
            ->assertJsonPath('data.isCall', false)
            ->assertJsonPath('data.completedByRole', null)
            ->assertJsonStructure(['data' => ['id', 'number', 'createdAt', 'category' => ['id', 'iconKey', 'name' => ['en', 'bn', 'hi']], 'employee' => ['designation', 'department', 'floor', 'room'], 'audio' => ['status', 'url', 'durationMs', 'script'], 'messages']]);

        $request = ServiceRequest::query()->with('audio')->firstOrFail();
        // Queue is sync in tests: the Hinglish announcement is ready and the assistant notified once.
        $this->assertSame('completed', $request->audio->processing_status->value);
        // Contract v3 §7: first name, cabin and item only.
        $this->assertSame('Akash Sir, Cabin Number 2 ne tea ka request bheja hai. Please jaldi pahuncha dijiye.', $request->audio->script_text);
        $this->assertSame(1, AppNotification::query()->where('user_id', $this->assistant->id)->where('type', 'new_request')->count());
    }

    public function test_idempotency_key_and_double_tap_protection(): void
    {
        $first = $this->createRequest([], 'key-1');
        $retry = $this->api($this->employee)->withHeaders(['Idempotency-Key' => 'key-1'])
            ->postJson('/api/v1/requests', ['categoryId' => $first->category_id]);
        $retry->assertCreated()->assertJsonPath('data.id', (string) $first->id);

        // Decision #4: same category within seconds without the same key is a double tap.
        $this->assertApiError(
            $this->api($this->employee)->postJson('/api/v1/requests', ['categoryId' => $first->category_id]),
            409,
            'DUPLICATE_REQUEST',
        );
    }

    public function test_create_needs_a_location_an_active_category_and_an_assistant(): void
    {
        $noDesk = User::factory()->withoutLocation()->create();
        $this->assertApiError($this->api($noDesk)->postJson('/api/v1/requests', ['categoryId' => $this->category()->id]), 422, 'MISSING_LOCATION');

        $inactive = $this->category();
        $inactive->update(['is_active' => false]);
        $this->assertApiError($this->api($this->employee)->postJson('/api/v1/requests', ['categoryId' => $inactive->id]), 422, 'CATEGORY_INACTIVE');

        OfficeAssistantSetting::query()->update(['is_designated' => false]);
        $this->assertApiError($this->api($this->employee)->postJson('/api/v1/requests', ['categoryId' => $this->category()->id]), 422, 'NO_ASSISTANT_CONFIGURED');
    }

    public function test_accept_once_then_complete(): void
    {
        $request = $this->createRequest();

        $this->api($this->assistant)->postJson("/api/v1/requests/{$request->id}/accept")->assertOk()->assertJsonPath('data.status', 'accepted');
        $this->assertApiError($this->api($this->assistant)->postJson("/api/v1/requests/{$request->id}/accept"), 409, 'ALREADY_ACCEPTED');
        $this->api($this->assistant)->postJson("/api/v1/requests/{$request->id}/complete")->assertOk()
            ->assertJsonPath('data.status', 'completed')
            ->assertJsonPath('data.completedByRole', 'office_assistant');

        $this->assertSame(
            ['request_accepted', 'request_completed'],
            AppNotification::query()->where('user_id', $this->employee->id)->orderBy('id')->pluck('type')->map->value->all(),
        );
        $this->assertSame(3, $request->statusLogs()->count());
    }

    public function test_decline_requires_a_reason_and_only_pending_can_be_declined(): void
    {
        $request = $this->createRequest();

        $this->assertApiError($this->api($this->assistant)->postJson("/api/v1/requests/{$request->id}/decline", []), 422, 'DECLINE_REASON_REQUIRED');
        $this->api($this->assistant)->postJson("/api/v1/requests/{$request->id}/decline", ['reason' => 'item_not_available', 'note' => ' Out of stock '])
            ->assertOk()
            ->assertJsonPath('data.declineReason', 'item_not_available')
            ->assertJsonPath('data.declineNote', 'Out of stock');
        $this->assertApiError($this->api($this->assistant)->postJson("/api/v1/requests/{$request->id}/complete"), 409, 'INVALID_STATUS_TRANSITION');
    }

    public function test_employee_can_cancel_an_accepted_request_and_the_assistant_is_told(): void
    {
        $request = $this->createRequest();
        $this->api($this->assistant)->postJson("/api/v1/requests/{$request->id}/accept")->assertOk();

        $this->api($this->employee)->postJson("/api/v1/requests/{$request->id}/cancel")->assertOk()->assertJsonPath('data.status', 'cancelled');

        $this->assertTrue(AppNotification::query()->where('user_id', $this->assistant->id)->where('type', 'request_cancelled')->exists());
    }

    public function test_requests_are_private_to_their_owner_and_assigned_assistant(): void
    {
        $request = $this->createRequest();
        $other = User::factory()->create();

        $this->assertApiError($this->api($other)->getJson("/api/v1/requests/{$request->id}"), 403, 'FORBIDDEN');
        $this->assertApiError($this->api($this->employee)->postJson("/api/v1/requests/{$request->id}/accept"), 403, 'FORBIDDEN');
        $this->api($this->assistant)->getJson("/api/v1/requests/{$request->id}")->assertOk();
    }

    public function test_list_scopes_for_each_role(): void
    {
        $pending = $this->createRequest();
        $this->travel(10)->seconds();
        $done = $this->createRequest(['categoryId' => $this->category()->id]);
        $this->api($this->assistant)->postJson("/api/v1/requests/{$done->id}/decline", ['reason' => 'other']);

        $this->api($this->employee)->getJson('/api/v1/requests?scope=mine')->assertOk()->assertJsonCount(2, 'data');
        $this->api($this->assistant)->getJson('/api/v1/requests?scope=queue')->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', (string) $pending->id);
        $this->api($this->assistant)->getJson('/api/v1/requests?scope=history')->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.status', 'declined');
        $this->assertApiError($this->api($this->employee)->getJson('/api/v1/requests?scope=queue'), 403, 'FORBIDDEN');
    }

    public function test_availability_change_keeps_existing_requests(): void
    {
        $request = $this->createRequest();

        $this->api($this->assistant)->patchJson('/api/v1/office-assistant/availability', ['availability' => 'on_break'])
            ->assertOk()->assertJsonPath('data.availability', 'on_break');

        $this->api($this->employee)->getJson('/api/v1/office-assistant/status')->assertJsonPath('data.availability', 'on_break');
        $this->assertSame('pending', $request->refresh()->status->value);
    }

    public function test_optional_quantity_and_guest_count_reach_the_assistant(): void
    {
        $this->employee->location->update(['room' => 'Meeting Room 3']);
        $response = $this->api($this->employee)->postJson('/api/v1/requests', [
            'categoryId' => $this->category()->id,
            'quantity' => 2,
            'guestCount' => 3,
        ])->assertCreated()->assertJsonPath('data.quantity', 2)->assertJsonPath('data.guestCount', 3);

        $request = ServiceRequest::query()->with('audio')->findOrFail((int) $response->json('data.id'));
        // A text room is read as written; guests are shown, not announced.
        $this->assertSame('Akash Sir, Meeting Room 3 ne 2 tea ka request bheja hai. Please jaldi pahuncha dijiye.', $request->audio->script_text);
        $this->api($this->assistant)->getJson('/api/v1/requests?scope=queue')
            ->assertJsonPath('data.0.quantity', 2)
            ->assertJsonPath('data.0.guestCount', 3);
    }

    public function test_quantity_and_guests_are_optional_and_bounded(): void
    {
        $this->api($this->employee)->postJson('/api/v1/requests', ['categoryId' => $this->category()->id])
            ->assertCreated()->assertJsonPath('data.quantity', null)->assertJsonPath('data.guestCount', null);

        $this->assertApiError($this->api($this->employee)->postJson('/api/v1/requests', ['categoryId' => $this->category()->id, 'quantity' => 0]), 422, 'VALIDATION_ERROR');
        $this->assertApiError($this->api($this->employee)->postJson('/api/v1/requests', ['categoryId' => $this->category()->id, 'guestCount' => 51]), 422, 'VALIDATION_ERROR');
    }

    public function test_instructions_are_translated_into_the_assistants_language(): void
    {
        $this->createRequest();
        $this->api($this->assistant)->getJson('/api/v1/requests?scope=queue')
            ->assertJsonPath('data.0.instructions', 'Two cups of tea.')
            ->assertJsonPath('data.0.instructionsTranslation', '(bn) Two cups of tea.')
            ->assertJsonPath('data.0.instructionsTranslationLanguage', 'bn');

        // Same language: the original is copied; no instructions: nulls.
        $this->assistant->update(['preferred_language' => Language::English]);
        $this->travel(10)->seconds();
        $same = $this->createRequest();
        $this->assertSame('Two cups of tea.', $same->refresh()->instructions_translation);
        $this->assertSame('en', $same->instructions_translation_language);
        $this->travel(10)->seconds();
        $this->api($this->employee)->postJson('/api/v1/requests', ['categoryId' => $this->category()->id])->assertCreated()
            ->assertJsonPath('data.instructionsTranslation', null)
            ->assertJsonPath('data.instructionsTranslationLanguage', null);
    }

    public function test_one_tap_call_creates_a_call_request_that_rings_the_assistant(): void
    {
        $response = $this->api($this->employee)->withHeaders(['Idempotency-Key' => 'bell-1'])->postJson('/api/v1/requests/call');

        $response->assertCreated()
            ->assertJsonPath('data.status', 'pending')
            ->assertJsonPath('data.isCall', true)
            ->assertJsonPath('data.category.iconKey', 'call')
            ->assertJsonPath('data.category.name.en', 'Call to cabin')
            ->assertJsonPath('data.instructions', null);
        $request = ServiceRequest::query()->with('audio')->findOrFail((int) $response->json('data.id'));
        $this->assertSame('Akash Sir, Cabin Number 2 se aapko bula rahe hain. Please jaldi aa jaiye.', $request->audio->script_text);
        $this->assertTrue(AppNotification::query()->where('user_id', $this->assistant->id)->where('type', 'new_request')->exists());
        $alerts = $this->pushesOfType('incoming_request');
        $this->assertCount(1, $alerts);
        $this->assertSame('1', $alerts[0]->data['isCall']);

        // Same key → same request; a second tap without it is a double tap.
        $this->api($this->employee)->withHeaders(['Idempotency-Key' => 'bell-1'])->postJson('/api/v1/requests/call')
            ->assertCreated()->assertJsonPath('data.id', (string) $request->id);
        $this->assertApiError($this->api($this->employee)->postJson('/api/v1/requests/call'), 409, 'DUPLICATE_REQUEST');
        $this->assertApiError($this->api($this->assistant)->postJson('/api/v1/requests/call'), 403, 'FORBIDDEN');
    }

    public function test_call_needs_a_location_and_an_active_call_category(): void
    {
        $noDesk = User::factory()->withoutLocation()->create();
        $this->assertApiError($this->api($noDesk)->postJson('/api/v1/requests/call'), 422, 'MISSING_LOCATION');

        RequestCategory::query()->where('icon_key', 'call')->update(['is_active' => false]);
        $this->assertApiError($this->api($this->employee)->postJson('/api/v1/requests/call'), 422, 'CATEGORY_INACTIVE');
    }

    public function test_categories_grid_does_not_include_the_call_category(): void
    {
        $this->category();
        $this->assertTrue(RequestCategory::query()->where('icon_key', 'call')->exists(), 'inserted by migration');

        $icons = collect($this->api($this->employee)->getJson('/api/v1/categories')->assertOk()->json('data'))->pluck('iconKey')->all();
        $this->assertSame(['tea'], $icons);
    }

    public function test_employee_can_complete_a_pending_request_and_the_alarm_stops(): void
    {
        $request = $this->createRequest();

        $this->api($this->employee)->postJson("/api/v1/requests/{$request->id}/complete")->assertOk()
            ->assertJsonPath('data.status', 'completed')
            ->assertJsonPath('data.completedByRole', 'employee');

        $this->assertSame($this->employee->id, $request->refresh()->completed_by);
        $this->assertTrue(AppNotification::query()->where('user_id', $this->assistant->id)->where('type', 'completed_by_employee')->exists());
        $this->assertFalse(AppNotification::query()->where('user_id', $this->employee->id)->where('type', 'request_completed')->exists());
        $cancels = $this->pushesOfType('incoming_request_cancel');
        $this->assertCount(1, $cancels);
        $this->assertSame((string) $request->id, $cancels[0]->data['requestId']);
    }

    public function test_employee_can_complete_an_accepted_request(): void
    {
        $request = $this->createRequest();
        $this->api($this->assistant)->postJson("/api/v1/requests/{$request->id}/accept")->assertOk();

        $this->api($this->employee)->postJson("/api/v1/requests/{$request->id}/complete")->assertOk()
            ->assertJsonPath('data.completedByRole', 'employee');

        $push = collect($this->sentPushes)->last(fn (array $p) => $p['message']->data['type'] === 'completed_by_employee');
        $this->assertSame('অনুরোধ বন্ধ হয়েছে', $push['message']->title);
        $this->assertSame('Akash স্যার (2) চা অনুরোধটি সম্পন্ন বলে জানিয়েছেন।', $push['message']->body);
        $this->assertApiError($this->api($this->employee)->postJson("/api/v1/requests/{$request->id}/complete"), 409, 'INVALID_STATUS_TRANSITION');
    }

    public function test_assistant_completes_only_accepted_requests_and_strangers_cannot_complete(): void
    {
        $request = $this->createRequest();

        $this->assertApiError($this->api($this->assistant)->postJson("/api/v1/requests/{$request->id}/complete"), 409, 'INVALID_STATUS_TRANSITION');
        $this->assertApiError($this->api(User::factory()->create())->postJson("/api/v1/requests/{$request->id}/complete"), 403, 'FORBIDDEN');
        $this->assertSame('pending', $request->refresh()->status->value);
    }
}
