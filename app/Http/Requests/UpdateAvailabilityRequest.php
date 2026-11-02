<?php

namespace App\Http\Requests;

use App\Enums\AssistantAvailability;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * `PATCH office-assistant/availability` (FR-17).
 */
class UpdateAvailabilityRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'availability' => ['required', Rule::enum(AssistantAvailability::class)],
        ];
    }
}
