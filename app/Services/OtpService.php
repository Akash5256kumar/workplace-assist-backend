<?php

namespace App\Services;

use App\Models\OtpCode;
use App\Models\User;
use App\Services\Otp\OtpSender;
use App\Support\ApiException;
use App\Support\ErrorCode;
use Illuminate\Support\Facades\Hash;

/**
 * Mobile number + OTP login (FR-01 / FR-09). Only registered, active
 * employees and assistants may sign in to the app.
 */
class OtpService
{
    public function __construct(private readonly OtpSender $sender) {}

    /**
     * @return int Seconds before another code may be requested.
     */
    public function request(string $phone): int
    {
        $this->appUser($phone);
        $cooldown = (int) config('workplace.otp.resend_after_seconds');

        $latest = OtpCode::query()->where('phone', $phone)->whereNull('consumed_at')->latest('id')->first();
        if ($latest !== null && $latest->created_at->diffInSeconds(now()) < $cooldown) {
            return (int) ceil($cooldown - $latest->created_at->diffInSeconds(now()));
        }

        $code = $this->generateCode();
        OtpCode::query()->where('phone', $phone)->whereNull('consumed_at')->delete();
        OtpCode::query()->create([
            'phone' => $phone,
            'code_hash' => Hash::make($code),
            'expires_at' => now()->addMinutes((int) config('workplace.otp.ttl_minutes')),
        ]);
        $this->sender->send($phone, $code);

        return $cooldown;
    }

    public function verify(string $phone, string $code): User
    {
        $user = $this->appUser($phone);
        $otp = OtpCode::query()->where('phone', $phone)->whereNull('consumed_at')->latest('id')->first();

        if ($otp === null) {
            throw new ApiException(ErrorCode::InvalidOtp);
        }
        if ($otp->expires_at->isPast() || $otp->attempts >= (int) config('workplace.otp.max_attempts')) {
            throw new ApiException(ErrorCode::OtpExpired);
        }
        if (! Hash::check($code, $otp->code_hash)) {
            $otp->increment('attempts');
            throw new ApiException(ErrorCode::InvalidOtp);
        }

        $otp->update(['consumed_at' => now()]);

        return $user;
    }

    private function appUser(string $phone): User
    {
        if (preg_match('/^\d{10}$/', $phone) !== 1) {
            throw new ApiException(ErrorCode::InvalidPhone);
        }
        $user = User::query()->where('phone', $phone)->first();
        if ($user === null) {
            throw new ApiException(ErrorCode::PhoneNotRegistered);
        }
        if (! $user->is_active) {
            throw new ApiException(ErrorCode::AccountInactive, 403);
        }
        // Admins use the web panel, not the mobile app.
        if ($user->isAdmin()) {
            throw new ApiException(ErrorCode::Forbidden, 403);
        }

        return $user;
    }

    private function generateCode(): string
    {
        $fixed = config('workplace.otp.fixed_code');
        if ($fixed && (app()->environment(['local', 'testing']) || config('workplace.otp.fixed_code_in_production'))) {
            return (string) $fixed;
        }

        return str_pad((string) random_int(0, 10 ** config('workplace.otp.length') - 1), config('workplace.otp.length'), '0', STR_PAD_LEFT);
    }
}
