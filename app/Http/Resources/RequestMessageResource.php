<?php

namespace App\Http\Resources;

use App\Models\RequestMessage;
use App\Services\AudioStorage;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Message inside a request (FR-06).
 *
 * @mixin RequestMessage
 */
class RequestMessageResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => (string) $this->id,
            'requestId' => (string) $this->request_id,
            'senderId' => (string) $this->sender_id,
            'senderName' => $this->sender->name,
            'senderRole' => $this->sender_role->value,
            'kind' => $this->kind->value,
            'createdAt' => $this->created_at->toIso8601ZuluString(),
            'processingStatus' => $this->processing_status->value,
            'text' => $this->text,
            'quickReplyKey' => $this->quick_reply_key,
            'quickReplyText' => $this->quick_reply_text,
            'audioUrl' => app(AudioStorage::class)->url($this->audio_path),
            'audioDurationMs' => $this->audio_duration_ms,
            'transcription' => $this->transcription,
            // In the recipient's preferred language (contract v3 §4).
            'translation' => $this->translated_text,
            'translationLanguage' => $this->translation_language,
            'sourceLanguage' => $this->source_language,
            'needsAcknowledgement' => $this->needsAcknowledgement(),
            'acknowledgedAt' => $this->acknowledged_at?->toIso8601ZuluString(),
        ];
    }
}
