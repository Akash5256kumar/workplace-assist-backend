<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

/**
 * Request message kinds (decisions #3 and #8).
 */
enum MessageKind: string implements HasLabel
{
    case Text = 'text';
    case QuickReply = 'quick_reply';
    case Voice = 'voice';

    public function getLabel(): string
    {
        return match ($this) {
            self::Text => 'Text',
            self::QuickReply => 'Quick reply',
            self::Voice => 'Voice',
        };
    }
}
