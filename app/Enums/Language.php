<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

/**
 * Supported app languages (FR-18).
 */
enum Language: string implements HasLabel
{
    case English = 'en';
    case Bengali = 'bn';
    case Hindi = 'hi';

    public function getLabel(): string
    {
        return match ($this) {
            self::English => 'English',
            self::Bengali => 'বাংলা (Bengali)',
            self::Hindi => 'हिन्दी (Hindi)',
        };
    }
}
