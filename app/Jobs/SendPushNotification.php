<?php

namespace App\Jobs;

use App\Enums\NotificationType;
use App\Models\AppNotification;
use App\Models\Device;
use App\Services\Push\IncomingRequestAlert;
use App\Services\Push\PushMessage;
use App\Services\Push\PushSender;
use App\Services\Push\RequestUpdateAlert;
use App\Support\PersonName;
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

    public function __construct(public readonly int $notificationId)
    {
        // Own queue + worker: a ring never waits behind slow TTS / speech jobs.
        $this->onQueue(config('workplace.push.queue'));
    }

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
        $preview = $data['preview'] ?? null;
        $replace = [
            'employee' => PersonName::first((string) $data['employeeName']),
            'room' => (string) ($data['employeeRoom'] ?? ''),
            'assistant' => $data['assistantName'],
            'category' => $data['categoryName'][$locale] ?? $data['categoryName']['en'],
            'preview' => (string) $preview,
        ];
        $key = 'notifications.'.$notification->type->value;
        $title = __($key.'.title', $replace, $locale);
        // Message types show the message itself when there is one (contract v3 §8).
        $body = __($key.(filled($preview) && $notification->type->isMessage() ? '.body_preview' : '.body'), $replace, $locale);

        $message = match ($notification->type) {
            NotificationType::NewRequest => IncomingRequestAlert::message($notification, $title, $body),
            NotificationType::RequestUpdate => RequestUpdateAlert::message($notification, $title, $body),
            default => new PushMessage($title, $body, [
                'type' => $notification->type->value,
                'requestId' => (string) $notification->request_id,
                'notificationId' => (string) $notification->id,
            ]),
        };
        // A ring that is no longer relevant is not sent; the stored notification stays.
        if ($message === null) {
            $notification->update(['push_status' => 'skipped']);

            return;
        }

        $invalid = $sender->send($tokens, $message);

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
