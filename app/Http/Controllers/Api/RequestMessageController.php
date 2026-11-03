<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreAudioMessageRequest;
use App\Http\Requests\StoreRequestMessageRequest;
use App\Http\Resources\RequestMessageResource;
use App\Http\Responses\ApiResponse;
use App\Models\RequestMessage;
use App\Models\ServiceRequest;
use App\Services\RequestMessaging;
use App\Support\ApiException;
use App\Support\ErrorCode;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/**
 * Messages inside a request (FR-06, FR-14, FR-22–24).
 */
class RequestMessageController extends Controller
{
    public function __construct(private readonly RequestMessaging $messaging) {}

    public function index(Request $request, ServiceRequest $serviceRequest): JsonResponse
    {
        Gate::authorize('view', $serviceRequest);

        return ApiResponse::ok(RequestMessageResource::collection($serviceRequest->messages()->with('sender')->get())->resolve($request));
    }

    public function store(StoreRequestMessageRequest $request, ServiceRequest $serviceRequest): JsonResponse
    {
        Gate::authorize('view', $serviceRequest);
        $user = $request->user();

        $message = $request->input('kind') === 'quick_reply'
            ? $this->sendQuickReply($request, $serviceRequest)
            : $this->messaging->sendText($user, $serviceRequest, (string) $request->input('text'));

        return ApiResponse::ok(RequestMessageResource::make($message->load('sender'))->resolve($request), 201);
    }

    /**
     * Voice from either side (contract v3 §3); who may still message is checked by the service.
     */
    public function storeAudio(StoreAudioMessageRequest $request, ServiceRequest $serviceRequest): JsonResponse
    {
        Gate::authorize('view', $serviceRequest);
        $message = $this->messaging->sendVoice($request->user(), $serviceRequest, $request->file('audio'), $request->integer('durationMs'));

        return ApiResponse::ok(RequestMessageResource::make($message->load('sender'))->resolve($request), 201);
    }

    public function retry(Request $request, ServiceRequest $serviceRequest, RequestMessage $message): JsonResponse
    {
        Gate::authorize('view', $serviceRequest);
        if ($message->request_id !== $serviceRequest->id) {
            throw new ApiException(ErrorCode::NotFound, 404);
        }

        return ApiResponse::ok(RequestMessageResource::make($this->messaging->retry($message)->load('sender'))->resolve($request));
    }

    private function sendQuickReply(StoreRequestMessageRequest $request, ServiceRequest $serviceRequest): RequestMessage
    {
        Gate::authorize('handle', $serviceRequest);

        return $this->messaging->sendQuickReply($request->user(), $serviceRequest, (string) $request->input('quickReplyKey'));
    }
}
