<?php

namespace App\Jobs;

use App\Models\Device;
use App\Models\ServiceRequest;
use App\Services\Push\IncomingRequestAlert;
use App\Services\Push\PushSender;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/**
 * Stops the assistant's ringing alert on every device once the request is no
 * longer pending (accepted, declined or cancelled by the employee).
 */
class CancelIncomingRequestAlert implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    /**
     * @var list<int>
     */
    public array $backoff = [2, 10];

    /**
     * @param  int|null  $assistantId  whose devices to silence; defaults to the request's assistant
     */
    public function __construct(public readonly int $requestId, public readonly ?int $assistantId = null)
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
        $tokens = Device::query()->where('user_id', $this->assistantId ?? $request->assistant_id)->where('platform', 'android')->pluck('token')->all();
        if ($tokens === []) {
            return;
        }
        $invalid = $sender->send($tokens, IncomingRequestAlert::cancel($request));
        if ($invalid !== []) {
            Device::query()->whereIn('token', $invalid)->delete();
        }
    }
}
