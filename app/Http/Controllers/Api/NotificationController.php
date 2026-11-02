<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\AppNotificationResource;
use App\Http\Responses\ApiResponse;
use App\Models\AppNotification;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * In-app notification centre (FR-25).
 */
class NotificationController extends Controller
{
    private const PAGE_SIZE = 100;

    public function index(Request $request): JsonResponse
    {
        $notifications = AppNotification::query()
            ->where('user_id', $request->user()->id)
            ->latest('created_at')
            ->latest('id')
            ->limit(self::PAGE_SIZE)
            ->get();

        return ApiResponse::ok(AppNotificationResource::collection($notifications)->resolve($request));
    }

    public function markRead(Request $request, AppNotification $notification): JsonResponse
    {
        abort_unless($notification->user_id === $request->user()->id, 404);
        $notification->update(['read_at' => $notification->read_at ?? now()]);

        return ApiResponse::ok();
    }

    public function markAllRead(Request $request): JsonResponse
    {
        AppNotification::query()->where('user_id', $request->user()->id)->whereNull('read_at')->update(['read_at' => now()]);

        return ApiResponse::ok();
    }
}
