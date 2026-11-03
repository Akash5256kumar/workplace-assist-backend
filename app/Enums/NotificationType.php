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
    // Contract v3 §2: the employee closed the task themselves.
    case CompletedByEmployee = 'completed_by_employee';
    // Contract v3 §5: new information on an accepted task; rings the assistant.
    case RequestUpdate = 'request_update';

    /**
     * Types about a message; their body shows the message preview.
     */
    public function isMessage(): bool
    {
        return in_array($this, [self::MessageReceived, self::ReplyReceived, self::RequestUpdate], true);
    }
}
