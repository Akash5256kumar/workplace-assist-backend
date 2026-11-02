<?php

namespace App\Models;

use Database\Factories\EmployeeLocationFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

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
}
