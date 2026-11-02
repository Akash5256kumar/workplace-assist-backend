<?php

namespace App\Http\Resources;

use App\Models\OfficeAssistantSetting;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Designated assistant + availability (FR-17).
 *
 * @mixin OfficeAssistantSetting
 */
class AssistantStatusResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => (string) $this->user_id,
            'name' => $this->user->name,
            'availability' => $this->availability->value,
        ];
    }
}
