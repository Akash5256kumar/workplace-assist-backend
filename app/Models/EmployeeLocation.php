<?php

namespace App\Models;

use Database\Factories\EmployeeLocationFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Floor + room / desk an employee sits at (FR-07).
 */
#[Fillable(['floor', 'room', 'is_active'])]
class EmployeeLocation extends Model
{
    /** @use HasFactory<EmployeeLocationFactory> */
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

    /**
     * @return HasMany<User, $this>
     */
    public function users(): HasMany
    {
        return $this->hasMany(User::class, 'location_id');
    }
}
