<?php

namespace App\Events;

use App\Models\ServiceRequest;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * Real-time hint (Laravel Reverb) that a request changed; apps reload it.
 */
class RequestUpdated implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets;

    public function __construct(public readonly int $requestId, public readonly int $employeeId, public readonly int $assistantId) {}

    public static function for(ServiceRequest $request): self
    {
        return new self($request->id, $request->employee_id, $request->assistant_id);
    }

    /**
     * @return array<int, PrivateChannel>
     */
    public function broadcastOn(): array
    {
        return [new PrivateChannel('users.'.$this->employeeId), new PrivateChannel('users.'.$this->assistantId)];
    }

    public function broadcastAs(): string
    {
        return 'request.updated';
    }

    /**
     * @return array{requestId: string}
     */
    public function broadcastWith(): array
    {
        return ['requestId' => (string) $this->requestId];
    }
}
