<?php

/*
 * Push notification text, localized for the recipient (decision #5).
 * :employee is the employee's first name; message types use `body_preview`
 * when the message text is available (contract v3 §8).
 */
return [
    'new_request' => [
        'title' => 'नया अनुरोध',
        'body' => ':employee सर (:room) ने :category मँगाया है',
    ],
    'request_accepted' => [
        'title' => 'अनुरोध स्वीकृत',
        'body' => 'आपका :category अनुरोध :assistant ने स्वीकार कर लिया है।',
    ],
    'request_declined' => [
        'title' => 'अनुरोध अस्वीकृत',
        'body' => 'आपका :category अनुरोध अस्वीकार कर दिया गया।',
    ],
    'request_completed' => [
        'title' => 'अनुरोध पूरा हुआ',
        'body' => 'आपका :category अनुरोध पूरा हो गया है।',
    ],
    'request_cancelled' => [
        'title' => 'अनुरोध रद्द',
        'body' => ':employee सर (:room) ने :category अनुरोध रद्द कर दिया।',
    ],
    'completed_by_employee' => [
        'title' => 'अनुरोध बंद हुआ',
        'body' => ':employee सर (:room) ने :category अनुरोध को पूरा बता दिया है।',
    ],
    'message_received' => [
        'title' => ':assistant का मैसेज',
        'body' => ':assistant ने :category के बारे में मैसेज भेजा है।',
        'body_preview' => ':preview',
    ],
    'reply_received' => [
        'title' => ':employee सर का जवाब (:room)',
        'body' => ':employee सर ने :category अनुरोध पर जवाब दिया है।',
        'body_preview' => ':preview',
    ],
    'request_update' => [
        'title' => ':employee सर का नया संदेश (:room)',
        'body' => ':employee सर ने :category अनुरोध के बारे में नई जानकारी भेजी है।',
        'body_preview' => ':preview',
    ],
];
