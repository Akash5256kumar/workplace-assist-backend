<?php

namespace Database\Factories;

use App\Enums\AssistantAvailability;
use App\Enums\Language;
use App\Enums\UserRole;
use App\Models\Department;
use App\Models\Designation;
use App\Models\EmployeeLocation;
use App\Models\OfficeAssistantSetting;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    /**
     * Define the model's default state: an employee with a desk.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'phone' => fake()->unique()->numerify('9#########'),
            'role' => UserRole::Employee,
            'employee_code' => fake()->unique()->bothify('SB-####'),
            'department_id' => Department::factory(),
            'designation_id' => Designation::factory(),
            'location_id' => EmployeeLocation::factory(),
            'preferred_language' => Language::English,
            'is_active' => true,
        ];
    }

    public function inactive(): static
    {
        return $this->state(fn () => ['is_active' => false]);
    }

    public function withoutLocation(): static
    {
        return $this->state(fn () => ['location_id' => null]);
    }

    /**
     * The designated Office Assistant (Bengali UI by default, FR-19).
     */
    public function designatedAssistant(): static
    {
        return $this->state(fn () => [
            'role' => UserRole::OfficeAssistant,
            'employee_code' => null,
            'department_id' => null,
            'designation_id' => null,
            'location_id' => null,
            'preferred_language' => Language::Bengali,
        ])->afterCreating(fn (User $user) => OfficeAssistantSetting::query()->create([
            'user_id' => $user->id,
            'is_designated' => true,
            'availability' => AssistantAvailability::Available,
        ]));
    }

    public function admin(): static
    {
        return $this->state(fn () => [
            'role' => UserRole::Admin,
            'email' => fake()->unique()->safeEmail(),
            'password' => 'password',
            'employee_code' => null,
            'department_id' => null,
            'designation_id' => null,
            'location_id' => null,
        ]);
    }
}
