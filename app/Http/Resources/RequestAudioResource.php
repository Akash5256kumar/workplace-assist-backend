<?php

namespace App\Http\Resources;

use App\Models\RequestAudio;
use App\Services\AudioStorage;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Hinglish announcement with a short-lived signed URL.
 *
 * @mixin RequestAudio
 */
class RequestAudioResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'status' => $this->processing_status->value,
            'url' => app(AudioStorage::class)->url($this->audio_path),
            'durationMs' => $this->duration_ms,
            'script' => $this->script_text,
        ];
    }
}
