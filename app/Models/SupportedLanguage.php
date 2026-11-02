<?php

namespace App\Models;

use Database\Factories\SupportedLanguageFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * App language configuration (FR-18).
 */
#[Fillable(['code', 'name', 'native_name', 'is_active', 'sort_order'])]
class SupportedLanguage extends Model
{
    /** @use HasFactory<SupportedLanguageFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, mixed>
     */
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }
}
