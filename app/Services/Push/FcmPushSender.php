<?php

namespace App\Services\Push;

use Kreait\Firebase\Contract\Messaging;
use Kreait\Firebase\Messaging\AndroidConfig;
use Kreait\Firebase\Messaging\ApnsConfig;
use Kreait\Firebase\Messaging\CloudMessage;
use Kreait\Firebase\Messaging\Notification;

/**
 * Firebase Cloud Messaging (FR-25). High priority on the app's "requests"
 * channel so new requests reach the assistant promptly.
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
