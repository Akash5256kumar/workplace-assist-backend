<?php

namespace App\Models;

use Database\Factories\OfficeSettingFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * Key/value office configuration.
 */
#[Fillable(['key', 'value'])]
class OfficeSetting extends Model
{
    /** @use HasFactory<OfficeSettingFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, mixed>
     */
    protected function casts(): array
    {
        return [
            'value' => 'array',
        ];
    }
}
