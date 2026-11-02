<?php

namespace App\Http\Controllers\Api;

use App\Enums\AssistantAvailability;
use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateAvailabilityRequest;
use App\Http\Resources\AssistantStatusResource;
use App\Http\Responses\ApiResponse;
use App\Services\AssistantDirectory;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Designated assistant status for employees and availability for the assistant (FR-17).
 */
class OfficeAssistantController extends Controller
{
    public function __construct(private readonly AssistantDirectory $assistants) {}

    public function status(Request $request): JsonResponse
    {
        return ApiResponse::ok(AssistantStatusResource::make($this->assistants->designatedSetting())->resolve($request));
    }

    public function updateAvailability(UpdateAvailabilityRequest $request): JsonResponse
    {
        $setting = $this->assistants->setAvailability(
            $request->user(),
            AssistantAvailability::from($request->string('availability')->toString()),
        );

        return ApiResponse::ok(AssistantStatusResource::make($setting)->resolve($request));
    }
}
