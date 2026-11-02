<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

/**
 * Office Assistant availability (FR-17).
 */
enum AssistantAvailability: string implements HasColor, HasLabel
{
    case Available = 'available';
    case OnBreak = 'on_break';
    case OffDuty = 'off_duty';

    public function getLabel(): string
    {
        return match ($this) {
            self::Available => 'Available',
            self::OnBreak => 'On break',
            self::OffDuty => 'Off duty',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Available => 'success',
            self::OnBreak => 'warning',
            self::OffDuty => 'gray',
        };
    }
}
