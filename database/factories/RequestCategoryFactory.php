<?php

namespace Database\Factories;

use App\Models\RequestCategory;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<RequestCategory>
 */
class RequestCategoryFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => ['en' => 'Tea', 'bn' => 'চা', 'hi' => 'चाय'],
            'icon_key' => 'tea',
            'is_active' => true,
            'sort_order' => 1,
        ];
    }
}
