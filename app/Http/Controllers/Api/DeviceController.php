<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreDeviceRequest;
use App\Http\Responses\ApiResponse;
use App\Models\Device;
use Illuminate\Http\JsonResponse;

/**
 * Registers the device's FCM token for the signed-in user. A token moves to
 * whoever signed in last on that device.
 */
class DeviceController extends Controller
{
    public function store(StoreDeviceRequest $request): JsonResponse
    {
        Device::query()->updateOrCreate(
            ['token' => $request->string('token')->toString()],
            [
                'user_id' => $request->user()->id,
                'platform' => $request->string('platform')->toString(),
                'personal_access_token_id' => $request->user()->currentAccessToken()?->id,
                'last_seen_at' => now(),
            ],
        );

        return ApiResponse::ok(null, 201);
    }
}
