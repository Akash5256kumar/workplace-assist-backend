<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * `POST requests/{id}/messages` — text or quick reply.
 */
class StoreRequestMessageRequest extends FormRequest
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
            'kind' => ['required', Rule::in(['text', 'quick_reply'])],
            'text' => ['nullable', 'string', 'max:'.config('workplace.requests.max_text_length')],
            'quickReplyKey' => ['nullable', 'string', 'max:64'],
        ];
    }
}
