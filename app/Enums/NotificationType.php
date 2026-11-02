<?php

namespace App\Enums;

/**
 * Notification events (FR-25).
 */
enum NotificationType: string
{
    case NewRequest = 'new_request';
    case RequestAccepted = 'request_accepted';
    case RequestDeclined = 'request_declined';
    case RequestCompleted = 'request_completed';
    case RequestCancelled = 'request_cancelled';
    case MessageReceived = 'message_received';
    case ReplyReceived = 'reply_received';
}
