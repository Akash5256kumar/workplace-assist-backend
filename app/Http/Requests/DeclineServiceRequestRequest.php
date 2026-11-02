<?php

namespace App\Http\Requests;

use App\Enums\DeclineReason;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * `POST requests/{id}/decline` (FR-13).
 */
class DeclineServiceRequestRequest extends FormRequest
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
            'reason' => ['nullable', Rule::enum(DeclineReason::class)],
            'note' => ['nullable', 'string', 'max:300'],
        ];
    }
}
