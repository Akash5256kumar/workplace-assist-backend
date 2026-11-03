<?php

namespace App\Jobs;

use App\Enums\ProcessingStatus;
use App\Events\RequestUpdated;
use App\Models\RequestMessage;
use App\Services\RequestMessaging;
use App\Services\Speech\Translator;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Throwable;

/**
 * Assistant free text (Bengali / Hindi / English) → the employee's language
 * (decision #8, contract v3 §4).
 */
class TranslateAssistantText implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    /**
     * @var list<int>
     */
    public array $backoff = [2, 5];

    public function __construct(public readonly int $messageId) {}

    public function handle(Translator $translator, RequestMessaging $messaging): void
    {
        $message = RequestMessage::query()->with('request')->findOrFail($this->messageId);
        $target = $message->recipient()->preferred_language->value;
        $translation = $translator->translate((string) $message->text, $target);
        $message->update([
            'source_language' => $translation['sourceLanguage'],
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
