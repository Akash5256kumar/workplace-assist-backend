<?php

namespace Tests\Feature;

use App\Jobs\ProcessVoiceMessage;
use App\Models\Device;
use App\Models\QuickReply;
use App\Models\RequestMessage;
use App\Models\ServiceRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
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
        $this->employee = User::factory()->create();
        $id = $this->api($this->employee)->postJson('/api/v1/requests', ['categoryId' => $this->category()->id])->json('data.id');
        $this->request = ServiceRequest::query()->findOrFail((int) $id);
        $this->api($this->assistant)->postJson("/api/v1/requests/{$id}/accept");
    }

    public function test_employee_reply_is_turned_into_audio_for_the_assistant(): void
    {
        $response = $this->api($this->employee)->postJson("/api/v1/requests/{$this->request->id}/messages", ['kind' => 'text', 'text' => 'Please make it strong']);

        $response->assertCreated()->assertJsonPath('data.senderRole', 'employee');
        $message = RequestMessage::query()->firstOrFail();
        $this->assertSame('completed', $message->processing_status->value);
        $this->assertNotNull($message->audio_path);
        $this->api($this->assistant)->getJson("/api/v1/requests/{$this->request->id}")
            ->assertJsonPath('data.messages.0.processingStatus', 'completed')
            ->assertJsonPath('data.messages.0.audioDurationMs', $message->audio_duration_ms);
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

        $this->api($this->assistant)->post("/api/v1/requests/{$this->request->id}/audio-messages", [
            'audio' => UploadedFile::fake()->create('voice.wav', 40, 'audio/wav'),
            'durationMs' => 3000,
        ], ['Accept' => 'application/json'])->assertCreated();

        $message = RequestMessage::query()->firstOrFail();
        $this->assertSame('completed', $message->processing_status->value);
        $this->assertNotEmpty($message->transcription);
        $this->assertNotEmpty($message->translated_text);
        $push = collect($this->sentPushes)->last();
        $this->assertSame(['emp-token'], $push['tokens']);
        $this->assertSame('message_received', $push['message']->data['type']);
        $this->assertSame((string) $this->request->id, $push['message']->data['requestId']);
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
