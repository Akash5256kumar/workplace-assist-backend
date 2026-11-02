<?php

namespace App\Services\Push;

interface PushSender
{
    /**
     * Sends to every token and returns the tokens the provider rejected as invalid.
     *
     * @param  list<string>  $tokens
     * @return list<string>
     */
    public function send(array $tokens, PushMessage $message): array;
}
