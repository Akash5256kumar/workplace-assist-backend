<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * `POST requests/{id}/audio-messages` — multipart voice upload (FR-22).
 */
class StoreAudioMessageRequest extends FormRequest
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
            'audio' => ['required', 'file', 'mimes:wav,m4a,mp3,ogg', 'max:'.config('workplace.requests.voice_max_kb')],
            'durationMs' => ['required', 'integer', 'min:0'],
        ];
    }
}
