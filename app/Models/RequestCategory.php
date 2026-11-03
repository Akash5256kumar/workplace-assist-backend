<?php

namespace App\Models;

use Database\Factories\RequestCategoryFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * Admin-managed request category; `name` is {en, bn, hi} (decision #9).
 */
#[Fillable(['name', 'icon_key', 'is_active', 'sort_order'])]
class RequestCategory extends Model
{
    /** @use HasFactory<RequestCategoryFactory> */
    use HasFactory;

    /**
     * Icon key of the one-tap bell's category; hidden from the request grid.
     */
    public const CALL_ICON = 'call';

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, mixed>
     */
    protected function casts(): array
    {
        return [
            'name' => 'array',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }
}
