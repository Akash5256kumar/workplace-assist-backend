<?php

namespace App\Models;

use App\Enums\MessageKind;
use App\Enums\ProcessingStatus;
use App\Enums\UserRole;
use Database\Factories\RequestMessageFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Text / quick reply / voice message inside a request (FR-06, FR-14, FR-22).
 */
#[Fillable(['request_id', 'sender_id', 'sender_role', 'kind', 'text', 'quick_reply_key', 'quick_reply_text', 'audio_path', 'audio_duration_ms', 'transcription', 'translated_text', 'source_language', 'processing_status', 'processing_error', 'recipient_notified_at'])]
class RequestMessage extends Model
{
    /** @use HasFactory<RequestMessageFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, mixed>
     */
    protected function casts(): array
    {
        return [
            'sender_role' => UserRole::class,
            'kind' => MessageKind::class,
            'processing_status' => ProcessingStatus::class,
            'quick_reply_text' => 'array',
            'audio_duration_ms' => 'integer',
            'recipient_notified_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<ServiceRequest, $this>
     */
    public function request(): BelongsTo
    {
        return $this->belongsTo(ServiceRequest::class, 'request_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function sender(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sender_id');
    }
}
