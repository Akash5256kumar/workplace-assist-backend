<?php

namespace App\Models;

use App\Enums\Language;
use App\Enums\UserRole;
use Database\Factories\UserFactory;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

/**
 * Employee, Office Assistant or Admin. Employees log in with phone + OTP;
 * admins use email + password on the web panel.
 */
#[Fillable(['name', 'phone', 'email', 'password', 'role', 'employee_code', 'department_id', 'designation_id', 'location_id', 'preferred_language', 'is_active', 'avatar_path'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable implements FilamentUser
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, mixed>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'role' => UserRole::class,
            'preferred_language' => Language::class,
            'is_active' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<Department, $this>
     */
    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    /**
     * @return BelongsTo<Designation, $this>
     */
    public function designation(): BelongsTo
    {
        return $this->belongsTo(Designation::class);
    }

    /**
     * @return BelongsTo<EmployeeLocation, $this>
     */
    public function location(): BelongsTo
    {
        return $this->belongsTo(EmployeeLocation::class);
    }

    /**
     * @return HasOne<OfficeAssistantSetting, $this>
     */
    public function assistantSetting(): HasOne
    {
        return $this->hasOne(OfficeAssistantSetting::class);
    }

    /**
     * @return HasMany<Device, $this>
     */
    public function devices(): HasMany
    {
        return $this->hasMany(Device::class);
    }

    /**
     * Only active admins may use the web panel (BRD §4.3); employees and the
     * assistant use the mobile app.
     */
    public function canAccessPanel(Panel $panel): bool
    {
        return $this->isAdmin() && $this->is_active;
    }

    public function isEmployee(): bool
    {
        return $this->role === UserRole::Employee;
    }

    public function isOfficeAssistant(): bool
    {
        return $this->role === UserRole::OfficeAssistant;
    }

    public function isAdmin(): bool
    {
        return $this->role === UserRole::Admin;
    }

    /**
     * Employees need a floor and room before requesting (BRD §24 edge case).
     */
    public function hasLocation(): bool
    {
        return $this->location !== null;
    }
}
