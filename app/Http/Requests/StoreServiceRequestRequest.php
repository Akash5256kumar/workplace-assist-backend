<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * `POST requests` (FR-03).
 */
class StoreServiceRequestRequest extends FormRequest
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
            'categoryId' => ['required', 'integer'],
            'instructions' => ['nullable', 'string', 'max:'.config('workplace.requests.max_instructions_length')],
            'quantity' => ['nullable', 'integer', 'min:1', 'max:'.config('workplace.requests.max_quantity')],
            'guestCount' => ['nullable', 'integer', 'min:1', 'max:'.config('workplace.requests.max_guest_count')],
        ];
    }
}
