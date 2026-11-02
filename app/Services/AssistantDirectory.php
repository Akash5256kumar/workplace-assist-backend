<?php

namespace App\Services;

use App\Enums\AssistantAvailability;
use App\Enums\RequestStatus;
use App\Models\OfficeAssistantSetting;
use App\Models\ServiceRequest;
use App\Models\User;
use App\Support\ApiException;
use App\Support\ErrorCode;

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

    /**
     * Decision #2: designate another assistant and hand over the pending queue.
     */
    public function designate(User $assistant): void
    {
        OfficeAssistantSetting::query()->where('is_designated', true)->update(['is_designated' => false]);
        OfficeAssistantSetting::query()->updateOrCreate(['user_id' => $assistant->id], ['is_designated' => true]);
        ServiceRequest::query()
            ->where('status', RequestStatus::Pending)
            ->where('assistant_id', '!=', $assistant->id)
            ->update(['assistant_id' => $assistant->id]);
    }
}
