<?php

/*
 * Push notification text, localized for the recipient (decision #5).
 * :employee is the employee's first name; message types use `body_preview`
 * when the message text is available (contract v3 §8).
 */
return [
    'new_request' => [
        'title' => 'নতুন অনুরোধ',
        'body' => ':employee স্যার (:room) :category চেয়েছেন',
    ],
    'request_accepted' => [
        'title' => 'অনুরোধ গৃহীত',
        'body' => 'আপনার :category অনুরোধ :assistant গ্রহণ করেছেন।',
    ],
    'request_declined' => [
        'title' => 'অনুরোধ প্রত্যাখ্যাত',
        'body' => 'আপনার :category অনুরোধ প্রত্যাখ্যান করা হয়েছে।',
    ],
    'request_completed' => [
        'title' => 'অনুরোধ সম্পন্ন',
        'body' => 'আপনার :category অনুরোধ সম্পন্ন হয়েছে।',
    ],
    'request_cancelled' => [
        'title' => 'অনুরোধ বাতিল',
        'body' => ':employee স্যার (:room) :category অনুরোধ বাতিল করেছেন।',
    ],
    'completed_by_employee' => [
        'title' => 'অনুরোধ বন্ধ হয়েছে',
        'body' => ':employee স্যার (:room) :category অনুরোধটি সম্পন্ন বলে জানিয়েছেন।',
    ],
    'message_received' => [
        'title' => ':assistant-এর মেসেজ',
        'body' => ':assistant আপনাকে :category নিয়ে মেসেজ পাঠিয়েছেন।',
        'body_preview' => ':preview',
    ],
    'reply_received' => [
        'title' => ':employee স্যারের উত্তর (:room)',
        'body' => ':employee স্যার :category অনুরোধে উত্তর দিয়েছেন।',
        'body_preview' => ':preview',
    ],
    'request_update' => [
        'title' => ':employee স্যারের নতুন বার্তা (:room)',
        'body' => ':employee স্যার :category অনুরোধ নিয়ে নতুন কিছু জানিয়েছেন।',
        'body_preview' => ':preview',
    ],
];
