<?php

namespace Tests\Feature;

use App\Enums\Language;
use App\Jobs\ProcessVoiceMessage;
use App\Jobs\SendPushNotification;
use App\Models\AppNotification;
use App\Models\Device;
use App\Models\EmployeeLocation;
use App\Models\QuickReply;
use App\Models\RequestMessage;
use App\Models\ServiceRequest;
use App\Models\User;
use App\Services\HinglishScript;
use App\Services\Push\PushMessage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
use Illuminate\Testing\TestResponse;
use RuntimeException;
use Tests\TestCase;

class MessagingTest extends TestCase
{
    use RefreshDatabase;

    private User $employee;

    private User $assistant;

    private ServiceRequest $request;

    protected function setUp(): void
    {
        parent::setUp();
        $this->assistant = User::factory()->designatedAssistant()->create();
        Device::query()->create(['user_id' => $this->assistant->id, 'token' => 'asst-android', 'platform' => 'android']);
        $this->employee = User::factory()->create([
            'name' => 'Akash Kumar',
            'location_id' => EmployeeLocation::factory()->create(['floor' => '1', 'room' => '2'])->id,
        ]);
        $id = $this->api($this->employee)->postJson('/api/v1/requests', ['categoryId' => $this->category()->id])->json('data.id');
        $this->request = ServiceRequest::query()->findOrFail((int) $id);
        $this->api($this->assistant)->postJson("/api/v1/requests/{$id}/accept");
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

    private function sendVoice(User $sender, ?ServiceRequest $request = null): TestResponse
    {
        return $this->api($sender)->post('/api/v1/requests/'.($request ?? $this->request)->id.'/audio-messages', [
            'audio' => UploadedFile::fake()->create('voice.wav', 40, 'audio/wav'),
            'durationMs' => 3000,
        ], ['Accept' => 'application/json']);
    }

    public function test_employee_text_gets_audio_and_a_translation_for_the_assistant(): void
    {
        $response = $this->api($this->employee)->postJson("/api/v1/requests/{$this->request->id}/messages", ['kind' => 'text', 'text' => 'Please make it strong']);

        $response->assertCreated()->assertJsonPath('data.senderRole', 'employee');
        $message = RequestMessage::query()->firstOrFail();
        $this->assertSame('completed', $message->processing_status->value);
        $this->assertNotNull($message->audio_path);
        $this->assertSame('Akash Sir ka message: Please make it strong', app(HinglishScript::class)->forReply('Akash Kumar', 'Please make it strong'));
        $this->api($this->assistant)->getJson("/api/v1/requests/{$this->request->id}")
            ->assertJsonPath('data.messages.0.processingStatus', 'completed')
            ->assertJsonPath('data.messages.0.audioDurationMs', $message->audio_duration_ms)
            ->assertJsonPath('data.messages.0.text', 'Please make it strong')
            ->assertJsonPath('data.messages.0.translation', '(bn) Please make it strong')
            ->assertJsonPath('data.messages.0.translationLanguage', 'bn')
            ->assertJsonPath('data.messages.0.sourceLanguage', 'en');
    }

    public function test_employee_message_on_an_accepted_task_rings_the_assistant(): void
    {
        $this->api($this->employee)->postJson("/api/v1/requests/{$this->request->id}/messages", ['kind' => 'text', 'text' => 'Bring two cups'])
            ->assertCreated()
            ->assertJsonPath('data.needsAcknowledgement', true)
            ->assertJsonPath('data.acknowledgedAt', null);
        $message = RequestMessage::query()->firstOrFail();

        // One notification per message, typed request_update.
        $notifications = AppNotification::query()->where('user_id', $this->assistant->id)->whereIn('type', ['request_update', 'reply_received'])->get();
        $this->assertCount(1, $notifications);
        $this->assertSame('request_update', $notifications[0]->type->value);
        $this->api($this->assistant)->getJson('/api/v1/notifications')
            ->assertJsonPath('data.0.type', 'request_update')
            ->assertJsonPath('data.0.employeeRoom', '2')
            ->assertJsonPath('data.0.preview', '(bn) Bring two cups');

        $alerts = $this->pushesOfType('request_update');
        $this->assertCount(1, $alerts);
        $alert = $alerts[0];
        $this->assertTrue($alert->dataOnly);
        $this->assertSame('update-'.$this->request->id, $alert->collapseKey);
        $this->assertSame([
            'type' => 'request_update',
            'requestId' => (string) $this->request->id,
            'requestNumber' => $this->request->request_number,
            'messageId' => (string) $message->id,
            'messageKind' => 'text',
            'employeeName' => 'Akash Kumar',
            'floor' => '1',
            'room' => '2',
            'categoryEn' => 'Tea',
            'categoryBn' => 'চা',
            'categoryHi' => 'चाय',
            'iconKey' => 'tea',
            'preview' => '(bn) Bring two cups',
            'locale' => 'bn',
            'notificationId' => (string) $notifications[0]->id,
        ], $alert->data);
    }

    public function test_employee_message_on_a_pending_task_is_a_normal_reply(): void
    {
        $this->travel(10)->seconds();
        $id = $this->api($this->employee)->postJson('/api/v1/requests', ['categoryId' => $this->category()->id])->json('data.id');
        $this->sentPushes = [];

        $this->api($this->employee)->postJson("/api/v1/requests/{$id}/messages", ['kind' => 'text', 'text' => 'Make it strong'])
            ->assertCreated()->assertJsonPath('data.needsAcknowledgement', false);

        $this->assertSame([], $this->pushesOfType('request_update'));
        $replies = $this->pushesOfType('reply_received');
        $this->assertCount(1, $replies);
        $this->assertFalse($replies[0]->dataOnly);
        $this->assertSame('Akash স্যারের উত্তর (2)', $replies[0]->title);
        $this->assertSame('(bn) Make it strong', $replies[0]->body);
    }

    public function test_employee_can_send_voice_translated_into_the_assistants_language(): void
    {
        // The fake provider's first sample is Bengali, the assistant's language: kept as is.
        $this->sendVoice($this->employee)->assertCreated()
            ->assertJsonPath('data.senderRole', 'employee')
            ->assertJsonPath('data.kind', 'voice');

        $message = RequestMessage::query()->firstOrFail();
        $this->assertSame('completed', $message->processing_status->value);
        $this->assertSame('bn', $message->source_language);
        $this->assertSame($message->transcription, $message->translated_text);
        $this->assertSame('bn', $message->translation_language);
        $this->assertTrue($message->needsAcknowledgement());
        $this->assertSame('voice', $this->pushesOfType('request_update')[0]->data['messageKind']);

        // Not after the task is closed, and never on someone else's request.
        $this->api($this->assistant)->postJson("/api/v1/requests/{$this->request->id}/complete")->assertOk();
        $this->assertApiError($this->sendVoice($this->employee), 409, 'INVALID_STATUS_TRANSITION');
        $this->assertApiError($this->sendVoice(User::factory()->create()), 403, 'FORBIDDEN');
    }

    public function test_assistant_text_is_translated_into_the_employees_language(): void
    {
        $this->employee->update(['preferred_language' => Language::Hindi]);

        $this->api($this->assistant)->postJson("/api/v1/requests/{$this->request->id}/messages", ['kind' => 'text', 'text' => 'আসছি'])
            ->assertCreated()
            ->assertJsonPath('data.needsAcknowledgement', false);

        $this->api($this->employee)->getJson("/api/v1/requests/{$this->request->id}")
            ->assertJsonPath('data.messages.0.translation', '(hi) আসছি')
            ->assertJsonPath('data.messages.0.translationLanguage', 'hi')
            ->assertJsonPath('data.messages.0.sourceLanguage', 'bn');
    }

    public function test_acknowledge_clears_open_updates_and_stops_the_alarm(): void
    {
        $this->api($this->employee)->postJson("/api/v1/requests/{$this->request->id}/messages", ['kind' => 'text', 'text' => 'Bring two cups']);
        $this->api($this->employee)->postJson("/api/v1/requests/{$this->request->id}/messages", ['kind' => 'text', 'text' => 'And sugar']);

        $this->assertApiError($this->api($this->employee)->postJson("/api/v1/requests/{$this->request->id}/acknowledge"), 403, 'FORBIDDEN');
        $response = $this->api($this->assistant)->postJson("/api/v1/requests/{$this->request->id}/acknowledge")->assertOk()
            ->assertJsonPath('data.id', (string) $this->request->id)
            ->assertJsonPath('data.messages.0.needsAcknowledgement', false)
            ->assertJsonPath('data.messages.1.needsAcknowledgement', false);
        $acknowledgedAt = $response->json('data.messages.0.acknowledgedAt');
        $this->assertNotNull($acknowledgedAt);

        $cancels = $this->pushesOfType('request_update_cancel');
        $this->assertCount(1, $cancels);
        $this->assertTrue($cancels[0]->dataOnly);
        $this->assertSame(['type' => 'request_update_cancel', 'requestId' => (string) $this->request->id], $cancels[0]->data);
        $this->assertSame('update-'.$this->request->id, $cancels[0]->collapseKey);

        // Idempotent: nothing left to acknowledge, still 200 and the time is kept.
        $this->travel(1)->minutes();
        $this->api($this->assistant)->postJson("/api/v1/requests/{$this->request->id}/acknowledge")->assertOk()
            ->assertJsonPath('data.messages.0.acknowledgedAt', $acknowledgedAt);
    }

    public function test_update_push_is_skipped_once_acknowledged_or_no_longer_accepted(): void
    {
        $this->api($this->employee)->postJson("/api/v1/requests/{$this->request->id}/messages", ['kind' => 'text', 'text' => 'Bring two cups']);
        $notification = AppNotification::query()->where('type', 'request_update')->firstOrFail();
        $this->api($this->assistant)->postJson("/api/v1/requests/{$this->request->id}/acknowledge")->assertOk();
        $this->sentPushes = [];

        // e.g. the push job ran late, after the assistant had already seen it.
        SendPushNotification::dispatchSync($notification->id);

        $this->assertSame('skipped', $notification->refresh()->push_status);
        $this->assertSame([], $this->pushesOfType('request_update'));
        $this->assertDatabaseHas('notifications', ['id' => $notification->id]);
    }

    public function test_leaving_accepted_acknowledges_open_updates(): void
    {
        $this->api($this->employee)->postJson("/api/v1/requests/{$this->request->id}/messages", ['kind' => 'text', 'text' => 'Bring two cups']);

        $this->api($this->employee)->postJson("/api/v1/requests/{$this->request->id}/cancel")->assertOk();

        $this->assertNotNull(RequestMessage::query()->firstOrFail()->acknowledged_at);
        $this->assertCount(1, $this->pushesOfType('request_update_cancel'));
    }

    public function test_completing_without_open_updates_sends_no_update_cancel(): void
    {
        $this->api($this->assistant)->postJson("/api/v1/requests/{$this->request->id}/complete")->assertOk();

        $this->assertSame([], $this->pushesOfType('request_update_cancel'));
    }

    public function test_quick_reply_is_sent_with_every_language(): void
    {
        QuickReply::factory()->create(['key' => 'on_my_way']);

        $this->api($this->assistant)->postJson("/api/v1/requests/{$this->request->id}/messages", ['kind' => 'quick_reply', 'quickReplyKey' => 'on_my_way'])
            ->assertCreated()
            ->assertJsonPath('data.kind', 'quick_reply')
            ->assertJsonPath('data.quickReplyText.bn', 'আসছি');
    }

    public function test_voice_message_is_transcribed_translated_and_pushed_in_the_recipient_language(): void
    {
        Device::query()->create(['user_id' => $this->employee->id, 'token' => 'emp-token', 'platform' => 'android']);

        $this->sendVoice($this->assistant)->assertCreated()->assertJsonPath('data.needsAcknowledgement', false);

        // Bengali sample → the employee's English.
        $message = RequestMessage::query()->firstOrFail();
        $this->assertSame('completed', $message->processing_status->value);
        $this->assertSame('স্যার, আপনার চা তৈরি।', $message->transcription);
        $this->assertSame('Sir, your tea is ready.', $message->translated_text);
        $this->assertSame('en', $message->translation_language);
        $this->assertSame('bn', $message->source_language);
        $push = collect($this->sentPushes)->last();
        $this->assertSame(['emp-token'], $push['tokens']);
        $this->assertSame('message_received', $push['message']->data['type']);
        $this->assertSame((string) $this->request->id, $push['message']->data['requestId']);
        $this->assertSame('Sir, your tea is ready.', $push['message']->body);
    }

    public function test_failed_transcription_keeps_the_original_audio_and_can_be_retried(): void
    {
        Queue::fake([ProcessVoiceMessage::class]);

        $this->api($this->assistant)->post("/api/v1/requests/{$this->request->id}/audio-messages", [
            'audio' => UploadedFile::fake()->create('voice.wav', 40, 'audio/wav'),
            'durationMs' => 3000,
        ], ['Accept' => 'application/json'])->assertCreated()->assertJsonPath('data.processingStatus', 'processing');

        // The provider keeps failing until the job's last attempt.
        $message = RequestMessage::query()->firstOrFail();
        (new ProcessVoiceMessage($message->id))->failed(new RuntimeException('provider down'));

        $this->assertSame('failed', $message->refresh()->processing_status->value);
        $this->assertNotNull($message->audio_path);
        $this->api($this->employee)->getJson("/api/v1/requests/{$this->request->id}")
            ->assertJsonPath('data.messages.0.processingStatus', 'failed')
            ->assertJsonPath('data.messages.0.audioUrl', fn (?string $url) => $url !== null);

        $this->api($this->assistant)->postJson("/api/v1/requests/{$this->request->id}/messages/{$message->id}/retry")
            ->assertOk()
            ->assertJsonPath('data.processingStatus', 'processing');
        Queue::assertPushed(ProcessVoiceMessage::class, 2);
    }

    public function test_too_short_voice_and_empty_text_are_rejected(): void
    {
        $this->assertApiError($this->api($this->assistant)->post("/api/v1/requests/{$this->request->id}/audio-messages", [
            'audio' => UploadedFile::fake()->create('voice.wav', 1, 'audio/wav'),
            'durationMs' => 200,
        ], ['Accept' => 'application/json']), 422, 'INVALID_AUDIO');

        $this->assertApiError(
            $this->api($this->employee)->postJson("/api/v1/requests/{$this->request->id}/messages", ['kind' => 'text', 'text' => '   ']),
            422,
            'MESSAGE_EMPTY',
        );
    }
}
