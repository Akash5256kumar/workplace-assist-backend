<?php

namespace App\Enums;

/**
 * Office Assistant availability (FR-17).
 */
enum AssistantAvailability: string
{
    case Available = 'available';
    case OnBreak = 'on_break';
    case OffDuty = 'off_duty';
}
