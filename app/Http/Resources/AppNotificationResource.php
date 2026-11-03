<?php

namespace App\Http\Resources;

use App\Models\AppNotification;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * In-app notification; the app localizes the text from type + params.
 *
 * @mixin AppNotification
 */
class AppNotificationResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => (string) $this->id,
            'type' => $this->type->value,
            'requestId' => (string) $this->request_id,
            'requestNumber' => $this->data['requestNumber'],
            'employeeName' => $this->data['employeeName'],
            'assistantName' => $this->data['assistantName'],
            'categoryName' => $this->data['categoryName'],
            'employeeRoom' => $this->data['employeeRoom'] ?? null,
            'preview' => $this->data['preview'] ?? null,
            'createdAt' => $this->created_at->toIso8601ZuluString(),
            'isRead' => $this->read_at !== null,
        ];
    }
}
