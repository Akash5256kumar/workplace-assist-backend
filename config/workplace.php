<?php

/*
 * WorkMate business configuration. Values the BRD leaves open are
 * marked "SPEC OPEN ITEM" so the answer is a config change, not a code change.
 */
return [

    'otp' => [
        // "log" writes the code to the log (dev). SPEC OPEN ITEM: SMS provider (e.g. MSG91).
        'driver' => env('OTP_DRIVER', 'log'),
        'length' => 6,
        'ttl_minutes' => 5,
        'max_attempts' => 5,
        'resend_after_seconds' => 30,
        // Accepted in local/testing, mirrors the Flutter mock (123456).
        'fixed_code' => env('OTP_FIXED_CODE'),
        // Pilot only: also accept the fixed code in production (no SMS provider yet).
        // Anyone who knows a registered number can sign in while this is on.
        'fixed_code_in_production' => (bool) env('OTP_FIXED_CODE_ENABLED', false),
    ],

    'requests' => [
        // Decision #4: only an accidental double tap is a duplicate.
        'duplicate_window_seconds' => 5,
        'number_prefix' => 'WA-',
        'max_instructions_length' => 200,
        // Optional steppers on the request sheet.
        'max_quantity' => 20,
        'max_guest_count' => 50,
        'max_text_length' => 300,
        // BRD §28.9: 60 s voice limit confirmed by the client (2026-11-02).
        'voice_min_ms' => 1000,
        'voice_max_ms' => 60000,
        'voice_max_kb' => 2048,
    ],

    'notifications' => [
        // Decision #5: wait for TTS / translation, then push once regardless.
        // 3 s (was 10): the alarm uses a fixed sound, so a fast ring matters more.
        'wait_for_processing_seconds' => 3,
    ],

    'speech' => [
        // "fake" (offline demo) or "google" (Cloud TTS / STT / Translate).
        'driver' => env('SPEECH_DRIVER', 'fake'),
        'google_api_key' => env('GOOGLE_CLOUD_API_KEY'),
        // Decision #7: request announcements are Hinglish.
        'tts_language' => 'hi-IN',
        'tts_voice' => env('GOOGLE_TTS_VOICE', 'hi-IN-Neural2-A'),
        // FR-23: Bengali, Hindi, English.
        'stt_languages' => ['bn-IN', 'hi-IN', 'en-IN'],
    ],

    'push' => [
        // "log" or "fcm" (needs FIREBASE_CREDENTIALS).
        'driver' => env('PUSH_DRIVER', 'log'),
        'android_channel' => 'requests',
        // Push jobs run on their own queue (deploy/workplace-push.service).
        'queue' => 'push',
    ],

    'audio' => [
        'disk' => env('AUDIO_DISK', 'audio'),
        'url_ttl_minutes' => 60,
    ],
];
