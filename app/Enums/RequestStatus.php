<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

/**
 * Request lifecycle (BRD §13). Completed, Declined and Cancelled are terminal.
 */
enum RequestStatus: string implements HasColor, HasLabel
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

    public function getLabel(): string
    {
        return match ($this) {
            self::Pending => 'Pending',
            self::Accepted => 'Accepted',
            self::Completed => 'Completed',
            self::Declined => 'Declined',
            self::Cancelled => 'Cancelled',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Pending => 'warning',
            self::Accepted => 'primary',
            self::Completed => 'success',
            self::Declined => 'danger',
            self::Cancelled => 'gray',
        };
    }
}
