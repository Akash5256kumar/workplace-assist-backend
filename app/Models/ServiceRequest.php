<?php

namespace App\Models;

use App\Enums\DeclineReason;
use App\Enums\RequestStatus;
use App\Support\PersonName;
use Database\Factories\ServiceRequestFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * An office assistance request (FR-03). Named ServiceRequest to avoid clashing with HTTP Request.
 */
#[Table('requests')]
#[Fillable(['request_number', 'employee_id', 'assistant_id', 'category_id', 'location_id', 'employee_snapshot', 'additional_note', 'instructions_translation', 'instructions_translation_language', 'quantity', 'guest_count', 'status', 'accepted_at', 'completed_at', 'completed_by', 'declined_at', 'cancelled_at', 'decline_reason', 'decline_note', 'idempotency_key', 'assistant_notified_at'])]
class ServiceRequest extends Model
{
    /** @use HasFactory<ServiceRequestFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, mixed>
     */
    protected function casts(): array
    {
        return [
            'employee_snapshot' => 'array',
            'quantity' => 'integer',
            'guest_count' => 'integer',
            'status' => RequestStatus::class,
            'decline_reason' => DeclineReason::class,
            'accepted_at' => 'datetime',
            'completed_at' => 'datetime',
            'declined_at' => 'datetime',
            'cancelled_at' => 'datetime',
            'assistant_notified_at' => 'datetime',
            'completed_by' => 'integer',
        ];
    }

    /**
     * The one-tap bell ("call me to my cabin").
     */
    public function isCall(): bool
    {
        return $this->category?->icon_key === RequestCategory::CALL_ICON;
    }

    /**
     * First word of the snapshot name, used as "{first name} Sir".
     */
    public function employeeFirstName(): string
    {
        return PersonName::first((string) ($this->employee_snapshot['name'] ?? ''));
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function employee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'employee_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function assistant(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assistant_id');
    }

    /**
     * @return BelongsTo<RequestCategory, $this>
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(RequestCategory::class, 'category_id');
    }

    /**
     * @return HasMany<RequestMessage, $this>
     */
    public function messages(): HasMany
    {
        return $this->hasMany(RequestMessage::class, 'request_id')->orderBy('created_at')->orderBy('id');
    }

    /**
     * @return HasOne<RequestAudio, $this>
     */
    public function audio(): HasOne
    {
        return $this->hasOne(RequestAudio::class, 'request_id');
    }

    /**
     * @return HasMany<RequestStatusLog, $this>
     */
    public function statusLogs(): HasMany
    {
        return $this->hasMany(RequestStatusLog::class, 'request_id');
    }
}
