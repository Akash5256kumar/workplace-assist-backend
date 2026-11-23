<?php

namespace App\Jobs;

use App\Models\RequestMessage;
use App\Services\RequestMessaging;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/**
 * Decision #5 fallback for messages: notify after the wait even if
 * translation / TTS is still running.
 */
class NotifyMessageRecipient implements ShouldQueue
{
    use Queueable;

    public function __construct(public readonly int $messageId)
    {
        // Own queue + worker: a ring never waits behind slow TTS / speech jobs.
        $this->onQueue(config('workplace.push.queue'));
    }

    public function handle(RequestMessaging $messaging): void
    {
        $message = RequestMessage::query()->find($this->messageId);
        if ($message !== null) {
            $messaging->notifyRecipient($message);
        }
    }
}
