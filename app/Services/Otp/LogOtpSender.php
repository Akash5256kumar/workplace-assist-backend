<?php

namespace App\Services\Otp;

use Illuminate\Support\Facades\Log;

/**
 * Development driver. SPEC OPEN ITEM: SMS gateway for production.
 */
class LogOtpSender implements OtpSender
{
    public function send(string $phone, string $code): void
    {
        Log::info('Login OTP', ['phone' => $phone, 'code' => $code]);
    }
}
