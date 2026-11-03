<?php

namespace App\Jobs;

use App\Enums\ProcessingStatus;
use App\Events\RequestUpdated;
use App\Models\RequestMessage;
use App\Services\AudioStorage;
use App\Services\RequestMessaging;
use App\Services\Speech\SpeechToText;
use App\Services\Speech\Translator;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Throwable;

/**
 * Voice message from either side → detect language → transcribe → translate
 * into the recipient's language (FR-24, contract v3 §3–4). The original
 * audio is never deleted (§11.1).
 */
class ProcessVoiceMessage implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    /**
     * @var list<int>
     */
    public array $backoff = [2, 5];

    public function __construct(public readonly int $messageId) {}

    public function handle(SpeechToText $stt, Translator $translator, AudioStorage $storage, RequestMessaging $messaging): void
    {
        $message = RequestMessage::query()->with('request')->findOrFail($this->messageId);
        $target = $message->recipient()->preferred_language->value;
        $transcript = $stt->transcribe($storage->get((string) $message->audio_path));
        $translation = $translator->translate($transcript->text, $target, $transcript->language);

        $message->update([
            'source_language' => $transcript->language,
            'transcription' => $transcript->text,
            'translated_text' => $translation['text'],
            'translation_language' => $target,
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
