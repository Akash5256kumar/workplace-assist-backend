<?php

/*
 * Push notification text, localized for the recipient (decision #5).
 * :employee is the employee's first name; message types use `body_preview`
 * when the message text is available (contract v3 §8).
 */
return [
    'new_request' => [
        'title' => 'New request',
        'body' => ':employee Sir (:room) requested :category',
    ],
    'request_accepted' => [
        'title' => 'Request accepted',
        'body' => 'Your :category request has been accepted by :assistant.',
    ],
    'request_declined' => [
        'title' => 'Request declined',
        'body' => 'Your :category request was declined.',
    ],
    'request_completed' => [
        'title' => 'Request completed',
        'body' => 'Your :category request is completed.',
    ],
    'request_cancelled' => [
        'title' => 'Request cancelled',
        'body' => ':employee Sir (:room) cancelled the :category request.',
    ],
    'completed_by_employee' => [
        'title' => 'Request closed',
        'body' => ':employee Sir (:room) marked the :category request as done.',
    ],
    'message_received' => [
        'title' => 'Message from :assistant',
        'body' => ':assistant sent you a message about :category.',
        'body_preview' => ':preview',
    ],
    'reply_received' => [
        'title' => 'Reply from :employee Sir (:room)',
        'body' => ':employee Sir replied on the :category request.',
        'body_preview' => ':preview',
    ],
    'request_update' => [
        'title' => 'Update from :employee Sir (:room)',
        'body' => ':employee Sir sent new information about the :category request.',
        'body_preview' => ':preview',
    ],
];
