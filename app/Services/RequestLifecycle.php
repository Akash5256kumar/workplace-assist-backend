<?php

namespace App\Services;

use App\Enums\DeclineReason;
use App\Enums\NotificationType;
use App\Enums\ProcessingStatus;
use App\Enums\RequestStatus;
use App\Events\RequestUpdated;
use App\Jobs\CancelIncomingRequestAlert;
use App\Jobs\CancelRequestUpdateAlert;
use App\Jobs\GenerateRequestAudio;
use App\Jobs\NotifyNewRequest;
use App\Jobs\TranslateRequestInstructions;
use App\Models\RequestCategory;
use App\Models\RequestMessage;
use App\Models\ServiceRequest;
use App\Models\User;
use App\Support\ApiException;
use App\Support\ErrorCode;
use Illuminate\Support\Facades\DB;

/**
 * Request creation and the status transition table (BRD §13.2). Every
 * transition is transactional, row-locked and logged.
 */
class RequestLifecycle
{
    public function __construct(
        private readonly AssistantDirectory $assistants,
        private readonly HinglishScript $script,
        private readonly NotificationCenter $notifications,
    ) {}

    public function create(User $employee, int $categoryId, ?string $instructions, ?string $idempotencyKey, ?int $quantity = null, ?int $guestCount = null): ServiceRequest
    {
        if ($idempotencyKey !== null) {
            $existing = ServiceRequest::query()->where('employee_id', $employee->id)->where('idempotency_key', $idempotencyKey)->first();
            if ($existing !== null) {
                return $existing;
            }
        }

        $category = RequestCategory::query()->find($categoryId);
        if ($category === null || ! $category->is_active) {
            throw new ApiException(ErrorCode::CategoryInactive);
        }
        $employee->loadMissing(['location', 'department', 'designation']);
        if (! $employee->hasLocation()) {
            throw new ApiException(ErrorCode::MissingLocation);
        }
        $assistant = $this->assistants->designated();

        // Decision #4: only an accidental double tap (same category, seconds apart) is a duplicate.
        $isDoubleTap = ServiceRequest::query()
            ->where('employee_id', $employee->id)
            ->where('category_id', $category->id)
            ->where('created_at', '>=', now()->subSeconds((int) config('workplace.requests.duplicate_window_seconds')))
            ->exists();
        if ($isDoubleTap) {
            throw new ApiException(ErrorCode::DuplicateRequest, 409);
        }

        $note = trim((string) $instructions);

        $request = DB::transaction(function () use ($employee, $category, $assistant, $note, $idempotencyKey, $quantity, $guestCount): ServiceRequest {
            $request = ServiceRequest::query()->create([
                'request_number' => 'pending-'.uniqid(),
                'employee_id' => $employee->id,
                'assistant_id' => $assistant->id,
                'category_id' => $category->id,
                'location_id' => $employee->location_id,
                // §22.1: snapshot so history stays accurate if the profile changes.
                'employee_snapshot' => [
                    'name' => $employee->name,
                    'employeeCode' => (string) $employee->employee_code,
                    'designation' => (string) $employee->designation?->name,
                    'department' => (string) $employee->department?->name,
                    'floor' => $employee->location->floor,
                    'room' => $employee->location->room,
                ],
                'additional_note' => $note === '' ? null : $note,
                'quantity' => $quantity,
                'guest_count' => $guestCount,
                'status' => RequestStatus::Pending,
                'idempotency_key' => $idempotencyKey,
            ]);
            $request->update(['request_number' => config('workplace.requests.number_prefix').(1000 + $request->id)]);
            $request->statusLogs()->create(['to_status' => RequestStatus::Pending, 'actor_id' => $employee->id, 'note' => 'created']);
            $request->audio()->create([
                'script_text' => $this->script->forRequest($request->load('category')),
                'processing_status' => ProcessingStatus::Pending,
            ]);

            return $request;
        });

        // Queued before the audio so the incoming alert can usually carry the translation.
        if ($request->additional_note !== null) {
            TranslateRequestInstructions::dispatch($request->id)->afterCommit();
        }
        // Audio is generated asynchronously; creation never waits for TTS (§10.5).
        GenerateRequestAudio::dispatch($request->id)->afterCommit();
        // Decision #5: the assistant is notified once — when the audio is ready, or after the wait.
        NotifyNewRequest::dispatch($request->id)->delay(now()->addSeconds((int) config('workplace.notifications.wait_for_processing_seconds')))->afterCommit();
        RequestUpdated::dispatch($request->id, $request->employee_id, $request->assistant_id);

        return $request;
    }

    /**
     * Contract v3 §1: the one-tap bell — a normal request in the `call` category,
     * with the same location, active-category and double-tap rules.
     */
    public function createCall(User $employee, ?string $idempotencyKey): ServiceRequest
    {
        $category = RequestCategory::query()->where('icon_key', RequestCategory::CALL_ICON)->first();
        if ($category === null) {
            throw new ApiException(ErrorCode::CategoryInactive);
        }

        return $this->create($employee, $category->id, null, $idempotencyKey);
    }

    public function accept(User $assistant, ServiceRequest $request): ServiceRequest
    {
        return $this->transition($request, $assistant, function (ServiceRequest $locked): void {
            if ($locked->status === RequestStatus::Accepted) {
                throw new ApiException(ErrorCode::AlreadyAccepted, 409);
            }
            $this->requireStatus($locked, [RequestStatus::Pending]);
            $locked->fill(['status' => RequestStatus::Accepted, 'accepted_at' => now()]);
        }, fn (ServiceRequest $updated) => $this->notifications->notify($updated->employee, NotificationType::RequestAccepted, $updated));
    }

    public function decline(User $assistant, ServiceRequest $request, ?DeclineReason $reason, ?string $note): ServiceRequest
    {
        if ($reason === null) {
            throw new ApiException(ErrorCode::DeclineReasonRequired);
        }

        return $this->transition($request, $assistant, function (ServiceRequest $locked) use ($reason, $note): void {
            $this->requireStatus($locked, [RequestStatus::Pending]);
            $trimmed = trim((string) $note);
            $locked->fill([
                'status' => RequestStatus::Declined,
                'declined_at' => now(),
                'decline_reason' => $reason,
                'decline_note' => $trimmed === '' ? null : $trimmed,
            ]);
        }, fn (ServiceRequest $updated) => $this->notifications->notify($updated->employee, NotificationType::RequestDeclined, $updated));
    }

    /**
     * The assigned assistant completes an accepted task; the owning employee may
     * also close it while pending or accepted (contract v3 §2). The other party is told.
     */
    public function complete(User $actor, ServiceRequest $request): ServiceRequest
    {
        $byEmployee = $actor->isEmployee();

        return $this->transition($request, $actor, function (ServiceRequest $locked) use ($actor, $byEmployee): void {
            $this->requireStatus($locked, $byEmployee ? [RequestStatus::Pending, RequestStatus::Accepted] : [RequestStatus::Accepted]);
            $locked->fill(['status' => RequestStatus::Completed, 'completed_at' => now(), 'completed_by' => $actor->id]);
        }, fn (ServiceRequest $updated) => $byEmployee
            ? $this->notifications->notify($updated->assistant, NotificationType::CompletedByEmployee, $updated)
            : $this->notifications->notify($updated->employee, NotificationType::RequestCompleted, $updated));
    }

    /**
     * Decision #1: the employee may cancel any time before completion.
     */
    public function cancel(User $employee, ServiceRequest $request): ServiceRequest
    {
        return $this->transition($request, $employee, function (ServiceRequest $locked): void {
            $this->requireStatus($locked, [RequestStatus::Pending, RequestStatus::Accepted]);
            $locked->fill(['status' => RequestStatus::Cancelled, 'cancelled_at' => now()]);
        }, fn (ServiceRequest $updated) => $this->notifications->notify($updated->assistant, NotificationType::RequestCancelled, $updated));
    }

    /**
     * Contract v3 §5: the assistant has seen the employee's new information.
     * Idempotent; allowed in any status. Always silences the update alarm.
     */
    public function acknowledgeUpdates(ServiceRequest $request): ServiceRequest
    {
        $this->markUpdatesAcknowledged($request);
        CancelRequestUpdateAlert::dispatch($request->id);
        event(RequestUpdated::for($request));

        return $request;
    }

    /**
     * Decision #5 fallback: notify the assistant once, even if TTS is slow or failed.
     */
    public function notifyAssistantOfNewRequest(ServiceRequest $request): void
    {
        $claimed = ServiceRequest::query()->whereKey($request->id)->whereNull('assistant_notified_at')->update(['assistant_notified_at' => now()]);
        if ($claimed === 1 && $request->status === RequestStatus::Pending) {
            $this->notifications->notify($request->assistant, NotificationType::NewRequest, $request);
        }
    }

    /**
     * @param  callable(ServiceRequest): void  $change
     * @param  callable(ServiceRequest): mixed  $afterCommit
     */
    private function transition(ServiceRequest $request, User $actor, callable $change, callable $afterCommit): ServiceRequest
    {
        $from = $request->status;
        $updated = DB::transaction(function () use ($request, $actor, $change, &$from): ServiceRequest {
            // Row lock prevents duplicate acceptance (BRD §13.3).
            $locked = ServiceRequest::query()->whereKey($request->id)->lockForUpdate()->firstOrFail();
            $from = $locked->status;
            $change($locked);
            $locked->save();
            $locked->statusLogs()->create(['from_status' => $from, 'to_status' => $locked->status, 'actor_id' => $actor->id]);

            return $locked;
        });

        $afterCommit($updated);
        // Any move out of Pending silences the assistant's incoming alert.
        if ($from === RequestStatus::Pending) {
            CancelIncomingRequestAlert::dispatch($updated->id);
        }
        // Leaving Accepted closes open updates and silences their alarm (contract v3 §2, §5).
        if ($from === RequestStatus::Accepted && $this->markUpdatesAcknowledged($updated) > 0) {
            CancelRequestUpdateAlert::dispatch($updated->id);
        }
        RequestUpdated::dispatch($updated->id, $updated->employee_id, $updated->assistant_id);

        return $updated;
    }

    /**
     * @return int Number of messages newly acknowledged.
     */
    private function markUpdatesAcknowledged(ServiceRequest $request): int
    {
        return RequestMessage::query()
            ->where('request_id', $request->id)
            ->where('needs_ack', true)
            ->whereNull('acknowledged_at')
            ->update(['acknowledged_at' => now()]);
    }

    /**
     * @param  list<RequestStatus>  $allowed
     */
    private function requireStatus(ServiceRequest $request, array $allowed): void
    {
        if (! in_array($request->status, $allowed, true)) {
            throw new ApiException(ErrorCode::InvalidStatusTransition, 409);
        }
    }
}
