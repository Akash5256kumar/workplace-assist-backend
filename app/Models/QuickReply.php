<?php

namespace App\Models;

use Database\Factories\QuickReplyFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * Preset assistant reply; `text` is {en, bn, hi} (decision #8).
 */
#[Fillable(['key', 'text', 'is_active', 'sort_order'])]
class QuickReply extends Model
{
    /** @use HasFactory<QuickReplyFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, mixed>
     */
    protected function casts(): array
    {
        return [
            'text' => 'array',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }
}
