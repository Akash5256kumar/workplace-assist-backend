<?php

namespace App\Jobs;

use App\Models\Device;
use App\Models\ServiceRequest;
use App\Services\Push\PushSender;
use App\Services\Push\RequestUpdateAlert;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/**
 * Stops the assistant's "new information" alarm on every Android device once
 * the updates are acknowledged or the task leaves Accepted (contract v3 §5).
 */
class CancelRequestUpdateAlert implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    /**
     * @var list<int>
     */
    public array $backoff = [2, 10];

    public function __construct(public readonly int $requestId)
    {
        // Own queue + worker: a ring never waits behind slow TTS / speech jobs.
        $this->onQueue(config('workplace.push.queue'));
    }

    public function handle(PushSender $sender): void
    {
        $request = ServiceRequest::query()->find($this->requestId);
        if ($request === null) {
            return;
        }
        $tokens = Device::query()->where('user_id', $request->assistant_id)->where('platform', 'android')->pluck('token')->all();
        if ($tokens === []) {
            return;
        }
        $invalid = $sender->send($tokens, RequestUpdateAlert::cancel($request));
        if ($invalid !== []) {
            Device::query()->whereIn('token', $invalid)->delete();
        }
    }
}
