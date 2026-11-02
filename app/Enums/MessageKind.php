<?php

namespace App\Enums;

/**
 * Request message kinds (decisions #3 and #8).
 */
enum MessageKind: string
{
    case Text = 'text';
    case QuickReply = 'quick_reply';
    case Voice = 'voice';
}
