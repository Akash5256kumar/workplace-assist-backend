<?php

namespace App\Services\Push;

/**
 * A push notification, already localized for its recipient.
 *
 * Data-only messages carry no system notification: the app's own handler
 * renders them (used for the assistant's full-screen incoming-request alert).
 */
final readonly class PushMessage
{
    /**
     * @param  array<string, string>  $data
     */
    public function __construct(
        public string $title,
        public string $body,
        public array $data,
        public bool $dataOnly = false,
    ) {}
}
