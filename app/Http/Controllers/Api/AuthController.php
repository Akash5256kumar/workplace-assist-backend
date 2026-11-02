<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\SendOtpRequest;
use App\Http\Requests\VerifyOtpRequest;
use App\Http\Resources\UserResource;
use App\Http\Responses\ApiResponse;
use App\Models\Device;
use App\Services\OtpService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Mobile number + OTP authentication (FR-01, FR-09).
 */
class AuthController extends Controller
{
    public function __construct(private readonly OtpService $otp) {}

    public function sendOtp(SendOtpRequest $request): JsonResponse
    {
        $phone = $request->string('phone')->toString();

        return ApiResponse::ok([
            'phone' => $phone,
            'expiresInSeconds' => (int) config('workplace.otp.ttl_minutes') * 60,
            'resendAfterSeconds' => $this->otp->request($phone),
        ]);
    }

    public function verifyOtp(VerifyOtpRequest $request): JsonResponse
    {
        $user = $this->otp->verify($request->string('phone')->toString(), $request->string('otp')->toString());
        $token = $user->createToken('mobile')->plainTextToken;

        return ApiResponse::ok([
            'token' => $token,
            'user' => UserResource::make($user->load(['department', 'designation', 'location']))->resolve($request),
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        $token = $request->user()->currentAccessToken();
        // Stop pushes to this device once it signs out.
        Device::query()->where('personal_access_token_id', $token->id)->delete();
        $token->delete();

        return ApiResponse::ok();
    }
}
