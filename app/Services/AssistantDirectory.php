<?php

namespace App\Services;

use App\Enums\AssistantAvailability;
use App\Enums\NotificationType;
use App\Enums\RequestStatus;
use App\Events\RequestUpdated;
use App\Jobs\CancelIncomingRequestAlert;
use App\Jobs\TranslateRequestInstructions;
use App\Models\OfficeAssistantSetting;
use App\Models\ServiceRequest;
use App\Models\User;
use App\Support\ApiException;
use App\Support\ErrorCode;
use Illuminate\Support\Facades\DB;

/**
 * The single designated Office Assistant (BRD §13.3). Admin can switch the
 * designation (decision #2); pending requests then move to the new assistant.
 */
class AssistantDirectory
{
    public function designatedSetting(): OfficeAssistantSetting
    {
        $setting = OfficeAssistantSetting::query()
            ->with('user')
            ->where('is_designated', true)
            ->whereHas('user', fn ($query) => $query->where('is_active', true))
            ->first();

        if ($setting === null) {
            throw new ApiException(ErrorCode::NoAssistantConfigured);
        }

        return $setting;
    }

    public function designated(): User
    {
        return $this->designatedSetting()->user;
    }

    public function setAvailability(User $assistant, AssistantAvailability $availability): OfficeAssistantSetting
    {
        $setting = OfficeAssistantSetting::query()->firstOrCreate(['user_id' => $assistant->id]);
        // FR-17: availability never changes existing request statuses.
        $setting->update(['availability' => $availability]);

        return $setting->refresh()->load('user');
    }

    public function __construct(private readonly NotificationCenter $notifications) {}

    /**
     * Decision #2: designate another assistant and hand over the pending
     * queue. The previous assistant's alerts stop and the new one's ring.
     *
     * @return int Number of pending requests handed over.
     */
    public function designate(User $assistant): int
    {
        $moved = DB::transaction(function () use ($assistant) {
            OfficeAssistantSetting::query()->where('is_designated', true)->update(['is_designated' => false]);
            OfficeAssistantSetting::query()->updateOrCreate(['user_id' => $assistant->id], ['is_designated' => true]);
            $pending = ServiceRequest::query()
                ->where('status', RequestStatus::Pending)
                ->where('assistant_id', '!=', $assistant->id)
                ->lockForUpdate()
                ->get();
            foreach ($pending as $request) {
                $previous = $request->assistant_id;
                $request->update(['assistant_id' => $assistant->id]);
                $request->statusLogs()->create(['from_status' => RequestStatus::Pending, 'to_status' => RequestStatus::Pending, 'note' => "reassigned from user {$previous}"]);
                $request->setAttribute('previous_assistant_id', $previous);
            }

            return $pending;
        });

        foreach ($moved as $request) {
            CancelIncomingRequestAlert::dispatch($request->id, $request->getAttribute('previous_assistant_id'));
            // Instructions follow the new assistant's language (no-op when it is the same).
            if ($request->additional_note !== null) {
                TranslateRequestInstructions::dispatch($request->id);
            }
            $this->notifications->notify($assistant, NotificationType::NewRequest, $request->refresh());
            event(RequestUpdated::for($request));
        }

        return $moved->count();
    }
}
