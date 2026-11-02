<?php

namespace App\Services\Push;

use Illuminate\Support\Facades\Log;

/**
 * Development driver: logs pushes instead of sending them.
 */
class LogPushSender implements PushSender
{
    public function send(array $tokens, PushMessage $message): array
    {
        Log::info('Push notification', ['tokens' => count($tokens), 'title' => $message->title, 'body' => $message->body, 'data' => $message->data]);

        return [];
    }
}
