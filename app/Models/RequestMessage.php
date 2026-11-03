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
#[Fillable(['request_id', 'sender_id', 'sender_role', 'kind', 'text', 'quick_reply_key', 'quick_reply_text', 'audio_path', 'audio_duration_ms', 'transcription', 'translated_text', 'translation_language', 'source_language', 'processing_status', 'processing_error', 'needs_ack', 'acknowledged_at', 'recipient_notified_at'])]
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
            'needs_ack' => 'boolean',
            'acknowledged_at' => 'datetime',
        ];
    }

    /**
     * An update on an accepted task the assistant hasn't acknowledged yet.
     */
    public function needsAcknowledgement(): bool
    {
        return $this->needs_ack && $this->acknowledged_at === null;
    }

    /**
     * The other party: the assistant for employee messages, else the employee.
     */
    public function recipient(): User
    {
        $request = $this->request()->with(['employee', 'assistant'])->firstOrFail();

        return $this->sender_role === UserRole::Employee ? $request->assistant : $request->employee;
    }

    /**
     * Short text for notifications, in [$recipient]'s language where possible.
     */
    public function previewFor(User $recipient): ?string
    {
        $preview = $this->translated_text
            ?? $this->transcription
            ?? $this->text
            ?? ($this->quick_reply_text[$recipient->preferred_language->value] ?? $this->quick_reply_text['en'] ?? null);

        return filled($preview) ? (string) $preview : null;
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
