<?php

namespace App\Http\Resources;

use App\Models\ServiceRequest;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Request with employee snapshot, audio and messages — mirrors the app's ServiceRequestModel.
 *
 * @mixin ServiceRequest
 */
class ServiceRequestResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $snapshot = $this->employee_snapshot;

        return [
            'id' => (string) $this->id,
            'number' => $this->request_number,
            'status' => $this->status->value,
            'createdAt' => $this->created_at->toIso8601ZuluString(),
            'instructions' => $this->additional_note,
            'quantity' => $this->quantity,
            'guestCount' => $this->guest_count,
            'assistantId' => (string) $this->assistant_id,
            'assistantName' => $this->assistant->name,
            'category' => RequestCategoryResource::make($this->category)->resolve($request),
            'employee' => [
                'id' => (string) $this->employee_id,
                'name' => $snapshot['name'],
                'employeeCode' => $snapshot['employeeCode'],
                'designation' => $snapshot['designation'],
                'department' => $snapshot['department'],
                'floor' => $snapshot['floor'],
                'room' => $snapshot['room'],
            ],
            'audio' => $this->audio ? RequestAudioResource::make($this->audio)->resolve($request) : ['status' => 'pending'],
            'messages' => RequestMessageResource::collection($this->messages)->resolve($request),
            'acceptedAt' => $this->accepted_at?->toIso8601ZuluString(),
            'completedAt' => $this->completed_at?->toIso8601ZuluString(),
            'declinedAt' => $this->declined_at?->toIso8601ZuluString(),
            'cancelledAt' => $this->cancelled_at?->toIso8601ZuluString(),
            'declineReason' => $this->decline_reason?->value,
            'declineNote' => $this->decline_note,
        ];
    }
}
