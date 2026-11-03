<?php

namespace App\Services\Push;

use Kreait\Firebase\Contract\Messaging;
use Kreait\Firebase\Messaging\AndroidConfig;
use Kreait\Firebase\Messaging\ApnsConfig;
use Kreait\Firebase\Messaging\CloudMessage;
use Kreait\Firebase\Messaging\Notification;

/**
 * Firebase Cloud Messaging (FR-25). High priority on the app's "requests"
 * channel so new requests reach the assistant promptly; iOS devices get a
 * visible APNs alert for every push.
 */
class FcmPushSender implements PushSender
{
    public function __construct(private readonly Messaging $messaging) {}

    public function send(array $tokens, PushMessage $message): array
    {
        if ($tokens === []) {
            return [];
        }

        if ($message->dataOnly) {
            // High priority wakes the app even when it is killed or in Doze, so it
            // can ring the full-screen incoming-request alert itself.
            $cloudMessage = CloudMessage::new()
                ->withData($message->data)
                ->withAndroidConfig(AndroidConfig::fromArray(array_filter([
                    'priority' => 'high',
                    'ttl' => '600s',
                    'collapse_key' => $message->collapseKey,
                ])));
            // iOS has no full-screen alarm and drops data-only pushes, so the
            // same ring shows there as an ordinary alert with sound.
            if ($message->title !== '') {
                $cloudMessage = $cloudMessage->withApnsConfig(ApnsConfig::fromArray([
                    'headers' => array_filter(['apns-priority' => '10', 'apns-collapse-id' => $message->collapseKey]),
                    'payload' => ['aps' => ['alert' => ['title' => $message->title, 'body' => $message->body], 'sound' => 'default']],
                ]));
            }
            $report = $this->messaging->sendMulticast($cloudMessage, $tokens);

            return array_values(array_merge($report->invalidTokens(), $report->unknownTokens()));
        }

        $cloudMessage = CloudMessage::new()
            ->withNotification(Notification::create($message->title, $message->body))
            ->withData($message->data)
            ->withAndroidConfig(AndroidConfig::fromArray([
                'priority' => 'high',
                'notification' => ['channel_id' => config('workplace.push.android_channel'), 'sound' => 'default'],
            ]))
            ->withApnsConfig(ApnsConfig::fromArray([
                'payload' => ['aps' => ['sound' => 'default']],
            ]));

        $report = $this->messaging->sendMulticast($cloudMessage, $tokens);

        return array_values(array_merge($report->invalidTokens(), $report->unknownTokens()));
    }
}
