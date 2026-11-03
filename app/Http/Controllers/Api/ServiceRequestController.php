<?php

namespace App\Http\Controllers\Api;

use App\Enums\DeclineReason;
use App\Enums\ProcessingStatus;
use App\Enums\RequestStatus;
use App\Events\RequestUpdated;
use App\Http\Controllers\Controller;
use App\Http\Requests\DeclineServiceRequestRequest;
use App\Http\Requests\RequestIndexRequest;
use App\Http\Requests\StoreServiceRequestRequest;
use App\Http\Resources\RequestAudioResource;
use App\Http\Resources\ServiceRequestResource;
use App\Http\Responses\ApiResponse;
use App\Jobs\GenerateRequestAudio;
use App\Models\ServiceRequest;
use App\Models\User;
use App\Services\RequestLifecycle;
use App\Support\ApiException;
use App\Support\ErrorCode;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/**
 * Request lifecycle endpoints (FR-03–FR-16, BRD §21).
 */
class ServiceRequestController extends Controller
{
    private const RELATIONS = ['category', 'assistant', 'audio', 'messages.sender'];

    public function __construct(private readonly RequestLifecycle $lifecycle) {}

    public function index(RequestIndexRequest $request): JsonResponse
    {
        $user = $request->user();
        $scope = $request->string('scope')->toString();

        $query = ServiceRequest::query()->with(self::RELATIONS);
        if ($scope === 'mine') {
            $this->requireEmployee($user);
            $query->where('employee_id', $user->id)->latest('created_at')->latest('id');
        } else {
            $this->requireAssistant($user);
            $query->where('assistant_id', $user->id);
            if ($scope === 'queue') {
                $query->whereIn('status', [RequestStatus::Pending, RequestStatus::Accepted])->oldest('created_at');
            } else {
                $query->whereIn('status', [RequestStatus::Completed, RequestStatus::Declined, RequestStatus::Cancelled])
                    ->when($request->date('from'), fn (Builder $q, $from) => $q->where('created_at', '>=', $from))
                    ->when($request->date('to'), fn (Builder $q, $to) => $q->where('created_at', '<=', $to))
                    ->latest('created_at');
            }
        }

        return ApiResponse::ok(ServiceRequestResource::collection($query->get())->resolve($request));
    }

    public function store(StoreServiceRequestRequest $request): JsonResponse
    {
        $this->requireEmployee($request->user());
        $created = $this->lifecycle->create(
            $request->user(),
            $request->integer('categoryId'),
            $request->input('instructions'),
            $request->header('Idempotency-Key'),
            $request->filled('quantity') ? $request->integer('quantity') : null,
            $request->filled('guestCount') ? $request->integer('guestCount') : null,
        );

        return ApiResponse::ok($this->present($created, $request), 201);
    }

    /**
     * Contract v3 §1: one-tap bell, "call me to my cabin". No body.
     */
    public function call(Request $request): JsonResponse
    {
        $this->requireEmployee($request->user());
        $created = $this->lifecycle->createCall($request->user(), $request->header('Idempotency-Key'));

        return ApiResponse::ok($this->present($created, $request), 201);
    }

    public function show(Request $request, ServiceRequest $serviceRequest): JsonResponse
    {
        Gate::authorize('view', $serviceRequest);

        return ApiResponse::ok($this->present($serviceRequest, $request));
    }

    public function accept(Request $request, ServiceRequest $serviceRequest): JsonResponse
    {
        Gate::authorize('handle', $serviceRequest);

        return ApiResponse::ok($this->present($this->lifecycle->accept($request->user(), $serviceRequest), $request));
    }

    public function decline(DeclineServiceRequestRequest $request, ServiceRequest $serviceRequest): JsonResponse
    {
        Gate::authorize('handle', $serviceRequest);
        $updated = $this->lifecycle->decline(
            $request->user(),
            $serviceRequest,
            DeclineReason::tryFrom((string) $request->input('reason')),
            $request->input('note'),
        );

        return ApiResponse::ok($this->present($updated, $request));
    }

    public function complete(Request $request, ServiceRequest $serviceRequest): JsonResponse
    {
        Gate::authorize('complete', $serviceRequest);

        return ApiResponse::ok($this->present($this->lifecycle->complete($request->user(), $serviceRequest), $request));
    }

    public function cancel(Request $request, ServiceRequest $serviceRequest): JsonResponse
    {
        Gate::authorize('cancel', $serviceRequest);

        return ApiResponse::ok($this->present($this->lifecycle->cancel($request->user(), $serviceRequest), $request));
    }

    /**
     * Contract v3 §5: the assistant has seen the employee's new information.
     */
    public function acknowledge(Request $request, ServiceRequest $serviceRequest): JsonResponse
    {
        Gate::authorize('handle', $serviceRequest);

        return ApiResponse::ok($this->present($this->lifecycle->acknowledgeUpdates($serviceRequest), $request));
    }

    public function audio(Request $request, ServiceRequest $serviceRequest): JsonResponse
    {
        Gate::authorize('view', $serviceRequest);

        return ApiResponse::ok(RequestAudioResource::make($serviceRequest->audio)->resolve($request));
    }

    public function retryAudio(Request $request, ServiceRequest $serviceRequest): JsonResponse
    {
        Gate::authorize('handle', $serviceRequest);
        $audio = $serviceRequest->audio;
        $audio->update(['processing_status' => ProcessingStatus::Processing, 'processing_error' => null]);
        GenerateRequestAudio::dispatch($serviceRequest->id);
        event(RequestUpdated::for($serviceRequest));

        return ApiResponse::ok(RequestAudioResource::make($audio->refresh())->resolve($request));
    }

    /**
     * @return array<string, mixed>
     */
    private function present(ServiceRequest $serviceRequest, Request $request): array
    {
        return ServiceRequestResource::make($serviceRequest->fresh(self::RELATIONS))->resolve($request);
    }

    private function requireEmployee(User $user): void
    {
        if (! $user->isEmployee()) {
            throw new ApiException(ErrorCode::Forbidden, 403);
        }
    }

    private function requireAssistant(User $user): void
    {
        if (! $user->isOfficeAssistant()) {
            throw new ApiException(ErrorCode::Forbidden, 403);
        }
    }
}
