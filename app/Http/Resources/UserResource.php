<?php

namespace App\Http\Resources;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * `user/profile` — mirrors the app's UserModel.
 *
 * @mixin User
 */
class UserResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => (string) $this->id,
            'name' => $this->name,
            'phone' => $this->phone,
            'role' => $this->role->value,
            'preferredLanguage' => $this->preferred_language->value,
            'employeeCode' => $this->employee_code,
            'designation' => $this->designation?->name,
            'department' => $this->department?->name,
            'floor' => $this->location?->floor,
            'room' => $this->location?->room,
            'avatarUrl' => null,
        ];
    }
}
