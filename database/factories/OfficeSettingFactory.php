<?php

namespace Database\Factories;

use App\Models\OfficeSetting;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<OfficeSetting>
 */
class OfficeSettingFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'key' => fake()->unique()->slug(),
            'value' => [],
        ];
    }
}
