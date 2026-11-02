<?php

namespace App\Enums;

/**
 * Roles returned to the app after OTP login (BRD §4).
 */
enum UserRole: string
{
    case Employee = 'employee';
    case OfficeAssistant = 'office_assistant';
    case Admin = 'admin';
}
