<?php

namespace App\Services\Push;

use App\Enums\RequestStatus;
use App\Models\AppNotification;
use App\Models\RequestMessage;
use App\Models\ServiceRequest;

/**
 * Data-only payloads that ring the assistant when the employee adds
 * information to an accepted task (contract v3 §5). Keys must match the app.
 */
final class RequestUpdateAlert
{
    public const TYPE = 'request_update';

    public const CANCEL_TYPE = 'request_update_cancel';

    /**
     * Null when the ring would be stale: the request is no longer accepted or
     * the message was already acknowledged.
     */
    public static function message(AppNotification $notification, string $title, string $body): ?PushMessage
    {
        $request = ServiceRequest::query()->with('category')->findOrFail($notification->request_id);
        $message = RequestMessage::query()->find((int) ($notification->data['messageId'] ?? 0));
        if ($request->status !== RequestStatus::Accepted || $message === null || ! $message->needsAcknowledgement()) {
            return null;
        }
        $employee = $request->employee_snapshot;
        $category = $request->category->name;

        return new PushMessage($title, $body, [
            'type' => self::TYPE,
            'requestId' => (string) $request->id,
            'requestNumber' => $request->request_number,
            'messageId' => (string) $message->id,
            'messageKind' => $message->kind->value,
            'employeeName' => (string) $employee['name'],
            'floor' => (string) $employee['floor'],
            'room' => (string) $employee['room'],
            'categoryEn' => (string) ($category['en'] ?? ''),
            'categoryBn' => (string) ($category['bn'] ?? ''),
            'categoryHi' => (string) ($category['hi'] ?? ''),
            'iconKey' => $request->category->icon_key,
            'preview' => (string) ($notification->data['preview'] ?? ''),
            'locale' => $notification->user->preferred_language->value,
            'notificationId' => (string) $notification->id,
        ], dataOnly: true, collapseKey: self::collapseKey($request));
    }

    public static function cancel(ServiceRequest $request): PushMessage
    {
        return new PushMessage('', '', ['type' => self::CANCEL_TYPE, 'requestId' => (string) $request->id], dataOnly: true, collapseKey: self::collapseKey($request));
    }

    private static function collapseKey(ServiceRequest $request): string
    {
        return 'update-'.$request->id;
    }
}
