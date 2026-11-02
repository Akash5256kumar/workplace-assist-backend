<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

/**
 * Roles returned to the app after OTP login (BRD §4).
 */
enum UserRole: string implements HasLabel
{
    case Employee = 'employee';
    case OfficeAssistant = 'office_assistant';
    case Admin = 'admin';

    public function getLabel(): string
    {
        return match ($this) {
            self::Employee => 'Employee',
            self::OfficeAssistant => 'Office Assistant',
            self::Admin => 'Admin',
        };
    }
}
