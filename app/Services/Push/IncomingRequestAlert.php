<?php

namespace App\Services\Push;

use App\Enums\RequestStatus;
use App\Models\AppNotification;
use App\Models\ServiceRequest;

/**
 * Data-only payloads for the assistant's full-screen incoming-request alert
 * (Android). Keys must match the app's `IncomingAlert.fromData`.
 */
final class IncomingRequestAlert
{
    public const TYPE = 'incoming_request';

    public const CANCEL_TYPE = 'incoming_request_cancel';

    /**
     * Null once the request has left Pending: a late ring would be stale (contract v3 §6).
     */
    public static function message(AppNotification $notification, string $title, string $body): ?PushMessage
    {
        $request = ServiceRequest::query()->with('category')->findOrFail($notification->request_id);
        if ($request->status !== RequestStatus::Pending) {
            return null;
        }
        $employee = $request->employee_snapshot;
        $category = $request->category->name;

        return new PushMessage($title, $body, [
            'type' => self::TYPE,
            'requestId' => (string) $request->id,
            'requestNumber' => $request->request_number,
            'employeeName' => (string) $employee['name'],
            'designation' => (string) $employee['designation'],
            'department' => (string) $employee['department'],
            'floor' => (string) $employee['floor'],
            'room' => (string) $employee['room'],
            'categoryEn' => (string) ($category['en'] ?? ''),
            'categoryBn' => (string) ($category['bn'] ?? ''),
            'categoryHi' => (string) ($category['hi'] ?? ''),
            'iconKey' => $request->category->icon_key,
            'isCall' => $request->isCall() ? '1' : '0',
            'instructions' => (string) ($request->instructions_translation ?? $request->additional_note),
            'quantity' => (string) ($request->quantity ?? ''),
            'guestCount' => (string) ($request->guest_count ?? ''),
            'locale' => $notification->user->preferred_language->value,
            'createdAt' => $request->created_at->toIso8601ZuluString(),
            'notificationId' => (string) $notification->id,
        ], dataOnly: true, collapseKey: self::collapseKey($request));
    }

    public static function cancel(ServiceRequest $request): PushMessage
    {
        return new PushMessage('', '', ['type' => self::CANCEL_TYPE, 'requestId' => (string) $request->id], dataOnly: true, collapseKey: self::collapseKey($request));
    }

    private static function collapseKey(ServiceRequest $request): string
    {
        return 'request-'.$request->id;
    }
}
