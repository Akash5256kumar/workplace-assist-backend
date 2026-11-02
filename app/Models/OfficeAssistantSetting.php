<?php

namespace App\Models;

use App\Enums\AssistantAvailability;
use Database\Factories\OfficeAssistantSettingFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Office Assistant settings; exactly one row is designated (BRD §13.3, decision #2).
 */
#[Fillable(['user_id', 'is_designated', 'availability', 'working_hours'])]
class OfficeAssistantSetting extends Model
{
    /** @use HasFactory<OfficeAssistantSettingFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, mixed>
     */
    protected function casts(): array
    {
        return [
            'is_designated' => 'boolean',
            'availability' => AssistantAvailability::class,
            'working_hours' => 'array',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
