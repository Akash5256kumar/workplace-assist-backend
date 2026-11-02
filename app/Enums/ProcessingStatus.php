<?php

namespace App\Enums;

/**
 * Async TTS / speech-to-text / translation status (BRD §11.2).
 */
enum ProcessingStatus: string
{
    case Pending = 'pending';
    case Processing = 'processing';
    case Completed = 'completed';
    case Failed = 'failed';
    case NotRequired = 'not_required';
}
