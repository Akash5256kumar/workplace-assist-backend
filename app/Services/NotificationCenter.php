<?php

namespace App\Services;

use App\Enums\NotificationType;
use App\Events\NotificationCreated;
use App\Jobs\SendPushNotification;
use App\Models\AppNotification;
use App\Models\RequestMessage;
use App\Models\ServiceRequest;
use App\Models\User;

/**
 * Creates in-app notifications and queues their push (FR-25). The stored
 * notification is the source of truth even if the push is missed.
 */
class NotificationCenter
{
    /**
     * @param  RequestMessage|null  $message  for message types: adds its preview (contract v3 §8)
     */
    public function notify(User $recipient, NotificationType $type, ServiceRequest $request, ?RequestMessage $message = null): AppNotification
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
                'employeeRoom' => (string) ($request->employee_snapshot['room'] ?? ''),
                'messageId' => $message?->id,
                'preview' => $message?->previewFor($recipient),
            ],
        ]);

        SendPushNotification::dispatch($notification->id)->afterCommit();
        NotificationCreated::dispatch($recipient->id, $notification->id);

        return $notification;
    }
}
