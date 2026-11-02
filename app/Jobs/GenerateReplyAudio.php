<?php

namespace App\Jobs;

use App\Enums\ProcessingStatus;
use App\Events\RequestUpdated;
use App\Models\RequestMessage;
use App\Services\AudioStorage;
use App\Services\HinglishScript;
use App\Services\RequestMessaging;
use App\Services\Speech\TextToSpeech;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Throwable;

/**
 * Employee text reply → Hinglish audio the assistant can listen to (decision #3).
 */
class GenerateReplyAudio implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    /**
     * @var list<int>
     */
    public array $backoff = [2, 5];

    public function __construct(public readonly int $messageId) {}

    public function handle(TextToSpeech $tts, AudioStorage $storage, HinglishScript $script, RequestMessaging $messaging): void
    {
        $message = RequestMessage::query()->with(['request', 'sender'])->findOrFail($this->messageId);
        $result = $tts->synthesize($script->forReply($message->sender->name, (string) $message->text));
        $message->update([
            'audio_path' => $storage->put('replies/'.$message->request_id, $result->bytes, $result->extension),
            'audio_duration_ms' => $result->durationMs,
            'processing_status' => ProcessingStatus::Completed,
        ]);
        $messaging->notifyRecipient($message);
        event(RequestUpdated::for($message->request));
    }

    public function failed(Throwable $exception): void
    {
        $message = RequestMessage::query()->with('request')->find($this->messageId);
        if ($message === null) {
            return;
        }
        $message->update(['processing_status' => ProcessingStatus::Failed, 'processing_error' => $exception->getMessage()]);
        app(RequestMessaging::class)->notifyRecipient($message);
        event(RequestUpdated::for($message->request));
    }
}
