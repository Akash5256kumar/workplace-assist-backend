<?php

namespace App\Models;

use App\Enums\ProcessingStatus;
use Database\Factories\RequestAudioFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Auto-generated Hinglish announcement of a request (FR-21).
 */
#[Table('request_audio')]
#[Fillable(['request_id', 'audio_path', 'script_text', 'audio_language', 'audio_provider', 'processing_status', 'duration_ms', 'processing_error'])]
class RequestAudio extends Model
{
    /** @use HasFactory<RequestAudioFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, mixed>
     */
    protected function casts(): array
    {
        return [
            'processing_status' => ProcessingStatus::class,
            'duration_ms' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<ServiceRequest, $this>
     */
    public function request(): BelongsTo
    {
        return $this->belongsTo(ServiceRequest::class, 'request_id');
    }
}
