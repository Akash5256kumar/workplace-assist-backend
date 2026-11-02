<?php

namespace App\Services;

use App\Enums\NotificationType;
use App\Events\NotificationCreated;
use App\Jobs\SendPushNotification;
use App\Models\AppNotification;
use App\Models\ServiceRequest;
use App\Models\User;

/**
 * Creates in-app notifications and queues their push (FR-25). The stored
 * notification is the source of truth even if the push is missed.
 */
class NotificationCenter
{
    public function notify(User $recipient, NotificationType $type, ServiceRequest $request): AppNotification
    {
        $request->loadMissing(['category', 'assistant']);

        $notification = AppNotification::query()->create([
            'user_id' => $recipient->id,
            'type' => $type,
            'request_id' => $request->id,
            'data' => [
                'requestNumber' => $request->request_number,
                'employeeName' => $request->employee_snapshot['name'],
                'assistantName' => $request->assistant?->name ?? '',
                'categoryName' => $request->category->name,
            ],
        ]);

        SendPushNotification::dispatch($notification->id)->afterCommit();
        NotificationCreated::dispatch($recipient->id, $notification->id);

        return $notification;
    }
}
