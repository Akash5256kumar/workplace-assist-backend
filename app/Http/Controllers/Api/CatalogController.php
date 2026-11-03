<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\QuickReplyResource;
use App\Http\Resources\RequestCategoryResource;
use App\Http\Responses\ApiResponse;
use App\Models\QuickReply;
use App\Models\RequestCategory;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Admin-managed reference data: categories (FR-02) and quick replies (decision #8).
 */
class CatalogController extends Controller
{
    public function categories(Request $request): JsonResponse
    {
        // The bell's category has its own button, not a tile in the grid (contract v3 §1).
        $categories = RequestCategory::query()
            ->where('is_active', true)
            ->where('icon_key', '!=', RequestCategory::CALL_ICON)
            ->orderBy('sort_order')
            ->get();

        return ApiResponse::ok(RequestCategoryResource::collection($categories)->resolve($request));
    }

    public function quickReplies(Request $request): JsonResponse
    {
        $replies = QuickReply::query()->where('is_active', true)->orderBy('sort_order')->get();

        return ApiResponse::ok(QuickReplyResource::collection($replies)->resolve($request));
    }
}
