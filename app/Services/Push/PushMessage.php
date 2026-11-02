<?php

namespace App\Services\Push;

/**
 * A push notification, already localized for its recipient.
 */
final readonly class PushMessage
{
    /**
     * @param  array<string, string>  $data
     */
    public function __construct(public string $title, public string $body, public array $data) {}
}
