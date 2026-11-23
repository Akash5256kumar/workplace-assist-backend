<?php

namespace App\Jobs;

use App\Models\ServiceRequest;
use App\Services\RequestLifecycle;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/**
 * Decision #5 fallback: if the announcement isn't ready after the wait, notify
 * the assistant anyway. No-op when the audio job already notified.
 */
class NotifyNewRequest implements ShouldQueue
{
    use Queueable;

    public function __construct(public readonly int $requestId)
    {
        // Own queue + worker: a ring never waits behind slow TTS / speech jobs.
        $this->onQueue(config('workplace.push.queue'));
    }

    public function handle(RequestLifecycle $lifecycle): void
    {
        $request = ServiceRequest::query()->with(['assistant', 'category'])->find($this->requestId);
        if ($request !== null) {
            $lifecycle->notifyAssistantOfNewRequest($request);
        }
    }
}
