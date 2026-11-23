<?php

namespace Tests\Feature;

use App\Enums\Language;
use App\Jobs\GenerateRequestAudio;
use App\Jobs\NotifyNewRequest;
use App\Jobs\SendPushNotification;
use App\Models\AppNotification;
use App\Models\Device;
use App\Models\ServiceRequest;
use App\Models\User;
use App\Services\Push\PushMessage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class IncomingAlertTest extends TestCase
{
    use RefreshDatabase;

    private User $assistant;

    private User $employee;

    protected function setUp(): void
    {
        parent::setUp();
        $this->assistant = User::factory()->designatedAssistant()->create(['preferred_language' => Language::Bengali]);
        Device::query()->create(['user_id' => $this->assistant->id, 'token' => 'asst-android', 'platform' => 'android']);
        $this->employee = User::factory()->create(['name' => 'Akash Kumar']);
    }

    private function createRequest(): ServiceRequest
    {
        $id = $this->api($this->employee)->postJson('/api/v1/requests', [
            'categoryId' => $this->category()->id,
            'instructions' => 'Two cups of tea.',
        ])->assertCreated()->json('data.id');

        return ServiceRequest::query()->findOrFail((int) $id);
    }

    /**
     * @return list<array{tokens: list<string>, message: PushMessage}>
     */
    private function pushesOfType(string $type): array
    {
        return array_values(array_filter($this->sentPushes, fn (array $push) => ($push['message']->data['type'] ?? null) === $type));
    }

    public function test_rings_go_on_the_push_queue_not_behind_speech_jobs(): void
    {
        Queue::fake();

        $this->createRequest();

        Queue::assertPushedOn('push', NotifyNewRequest::class);
        Queue::assertPushed(GenerateRequestAudio::class, fn (GenerateRequestAudio $job) => $job->queue === null);
    }

    public function test_new_request_rings_the_assistant_with_a_data_only_alert(): void
    {
        $request = $this->createRequest();

        $alerts = $this->pushesOfType('incoming_request');
        $this->assertCount(1, $alerts);
        $alert = $alerts[0]['message'];
        $this->assertTrue($alert->dataOnly);
        $this->assertSame(['asst-android'], $alerts[0]['tokens']);
        $this->assertSame((string) $request->id, $alert->data['requestId']);
        $this->assertSame('Akash Kumar', $alert->data['employeeName']);
        $this->assertSame('চা', $alert->data['categoryBn']);
        // Instructions in the assistant's language (contract v3 §6).
        $this->assertSame('(bn) Two cups of tea.', $alert->data['instructions']);
        $this->assertSame('0', $alert->data['isCall']);
        $this->assertSame('bn', $alert->data['locale']);
        $this->assertSame('request-'.$request->id, $alert->collapseKey);
        foreach ($alert->data as $value) {
            $this->assertIsString($value, 'FCM data values must be strings');
        }
    }

    public function test_accepting_or_cancelling_stops_the_alert_on_the_assistants_devices(): void
    {
        $accepted = $this->createRequest();
        $this->api($this->assistant)->postJson("/api/v1/requests/{$accepted->id}/accept")->assertOk();

        $this->travel(10)->seconds();
        $cancelled = $this->createRequest();
        $this->api($this->employee)->postJson("/api/v1/requests/{$cancelled->id}/cancel")->assertOk();

        $cancels = $this->pushesOfType('incoming_request_cancel');
        $this->assertSame([(string) $accepted->id, (string) $cancelled->id], array_map(fn (array $push) => $push['message']->data['requestId'], $cancels));
        $this->assertTrue($cancels[0]['message']->dataOnly);
        $this->assertSame('request-'.$accepted->id, $cancels[0]['message']->collapseKey);
    }

    public function test_incoming_push_is_skipped_once_the_request_is_no_longer_pending(): void
    {
        $request = $this->createRequest();
        $notification = AppNotification::query()->where('type', 'new_request')->firstOrFail();
        $this->api($this->assistant)->postJson("/api/v1/requests/{$request->id}/accept")->assertOk();
        $this->sentPushes = [];

        // e.g. the push job was delayed until after the assistant accepted.
        SendPushNotification::dispatchSync($notification->id);

        $this->assertSame([], $this->pushesOfType('incoming_request'));
        $this->assertSame('skipped', $notification->refresh()->push_status);
    }

    public function test_completing_an_accepted_request_sends_no_extra_cancel(): void
    {
        $request = $this->createRequest();
        $this->api($this->assistant)->postJson("/api/v1/requests/{$request->id}/accept")->assertOk();
        $this->api($this->assistant)->postJson("/api/v1/requests/{$request->id}/complete")->assertOk();

        $this->assertCount(1, $this->pushesOfType('incoming_request_cancel'));
    }
}
