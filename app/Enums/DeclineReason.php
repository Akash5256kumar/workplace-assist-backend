<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

/**
 * Mandatory decline reasons (FR-13).
 */
enum DeclineReason: string implements HasLabel
{
    case CurrentlyUnavailable = 'currently_unavailable';
    case ItemNotAvailable = 'item_not_available';
    case CannotBeFulfilled = 'cannot_be_fulfilled';
    case Other = 'other';

    public function getLabel(): string
    {
        return match ($this) {
            self::CurrentlyUnavailable => 'Currently unavailable',
            self::ItemNotAvailable => 'Item not available',
            self::CannotBeFulfilled => 'Request cannot be fulfilled',
            self::Other => 'Other',
        };
    }
}
