<?php

namespace Tests\Feature;

use App\Models\AppNotification;
use App\Models\OfficeAssistantSetting;
use App\Models\ServiceRequest;
use App\Models\User;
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
        $this->employee = User::factory()->create(['name' => 'Akash Kumar']);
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
            ->assertJsonStructure(['data' => ['id', 'number', 'createdAt', 'category' => ['id', 'iconKey', 'name' => ['en', 'bn', 'hi']], 'employee' => ['designation', 'department', 'floor', 'room'], 'audio' => ['status', 'url', 'durationMs', 'script'], 'messages']]);

        $request = ServiceRequest::query()->with('audio')->firstOrFail();
        // Queue is sync in tests: the Hinglish announcement is ready and the assistant notified once.
        $this->assertSame('completed', $request->audio->processing_status->value);
        $this->assertStringContainsString('Akash Kumar ne tea ka request bheja hai', $request->audio->script_text);
        $this->assertStringContainsString('Instructions: Two cups of tea.', $request->audio->script_text);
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
        $this->api($this->assistant)->postJson("/api/v1/requests/{$request->id}/complete")->assertOk()->assertJsonPath('data.status', 'completed');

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
        $response = $this->api($this->employee)->postJson('/api/v1/requests', [
            'categoryId' => $this->category()->id,
            'quantity' => 2,
            'guestCount' => 3,
        ])->assertCreated()->assertJsonPath('data.quantity', 2)->assertJsonPath('data.guestCount', 3);

        $request = ServiceRequest::query()->with('audio')->findOrFail((int) $response->json('data.id'));
        $this->assertStringContainsString('Quantity 2 chahiye. 3 guests aaye hain.', $request->audio->script_text);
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
}
