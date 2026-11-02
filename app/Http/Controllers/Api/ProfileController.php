<?php

namespace App\Http\Controllers\Api;

use App\Enums\Language;
use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateLanguageRequest;
use App\Http\Resources\UserResource;
use App\Http\Responses\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * The signed-in user's profile (FR-07) and language preference (FR-19).
 */
class ProfileController extends Controller
{
    public function show(Request $request): JsonResponse
    {
        return ApiResponse::ok(UserResource::make($request->user()->load(['department', 'designation', 'location']))->resolve($request));
    }

    public function updateLanguage(UpdateLanguageRequest $request): JsonResponse
    {
        $user = $request->user();
        $user->update(['preferred_language' => Language::from($request->string('language')->toString())]);

        return ApiResponse::ok(UserResource::make($user->load(['department', 'designation', 'location']))->resolve($request));
    }
}
