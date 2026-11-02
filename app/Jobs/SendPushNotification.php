<?php

namespace App\Jobs;

use App\Enums\NotificationType;
use App\Models\AppNotification;
use App\Models\Device;
use App\Services\Push\IncomingRequestAlert;
use App\Services\Push\PushMessage;
use App\Services\Push\PushSender;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/**
 * Delivers a notification as an FCM push in the recipient's language, with
 * retries and invalid-token cleanup (FR-25 delivery logging).
 */
class SendPushNotification implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    /**
     * @var list<int>
     */
    public array $backoff = [5, 30];

    public function __construct(public readonly int $notificationId) {}

    public function handle(PushSender $sender): void
    {
        $notification = AppNotification::query()->with('user.devices')->find($this->notificationId);
        if ($notification === null) {
            return;
        }

        $tokens = $notification->user->devices->pluck('token')->all();
        if ($tokens === []) {
            $notification->update(['push_status' => 'no_devices']);

            return;
        }

        $locale = $notification->user->preferred_language->value;
        $data = $notification->data;
        $replace = [
            'employee' => $data['employeeName'],
            'assistant' => $data['assistantName'],
            'category' => $data['categoryName'][$locale] ?? $data['categoryName']['en'],
        ];
        $key = 'notifications.'.$notification->type->value;

        $invalid = $sender->send($tokens, $notification->type === NotificationType::NewRequest
            ? IncomingRequestAlert::message($notification, __($key.'.title', $replace, $locale), __($key.'.body', $replace, $locale))
            : new PushMessage(
                __($key.'.title', $replace, $locale),
                __($key.'.body', $replace, $locale),
                [
                    'type' => $notification->type->value,
                    'requestId' => (string) $notification->request_id,
                    'notificationId' => (string) $notification->id,
                ],
            ));

        if ($invalid !== []) {
            Device::query()->whereIn('token', $invalid)->delete();
        }
        $notification->update(['push_status' => 'sent']);
    }

    public function failed(): void
    {
        AppNotification::query()->whereKey($this->notificationId)->update(['push_status' => 'failed']);
    }
}
