<?php

namespace App\Enums;

/**
 * Request lifecycle (BRD §13). Completed, Declined and Cancelled are terminal.
 */
enum RequestStatus: string
{
    case Pending = 'pending';
    case Accepted = 'accepted';
    case Completed = 'completed';
    case Declined = 'declined';
    case Cancelled = 'cancelled';

    /**
     * Whether the request still needs work (Pending or Accepted).
     */
    public function isActive(): bool
    {
        return in_array($this, [self::Pending, self::Accepted], true);
    }
}
