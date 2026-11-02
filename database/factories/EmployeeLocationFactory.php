<?php

namespace Database\Factories;

use App\Models\EmployeeLocation;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<EmployeeLocation>
 */
class EmployeeLocationFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'floor' => (string) fake()->numberBetween(1, 5),
            'room' => 'Desk '.fake()->unique()->numberBetween(1, 999),
            'is_active' => true,
        ];
    }
}
