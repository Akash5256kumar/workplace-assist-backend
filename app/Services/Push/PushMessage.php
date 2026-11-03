<?php

namespace App\Services\Push;

/**
 * A push notification, already localized for its recipient.
 *
 * Data-only messages carry no system notification: the app's own handler
 * renders them (used for the assistant's full-screen incoming-request alert).
 * A collapse key lets a later push (e.g. the alert's cancel) replace one
 * that is still undelivered on Android.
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
        public ?string $collapseKey = null,
    ) {}
}
