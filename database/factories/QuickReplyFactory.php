<?php

namespace Database\Factories;

use App\Models\QuickReply;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<QuickReply>
 */
class QuickReplyFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'key' => fake()->unique()->slug(2),
            'text' => ['en' => 'On my way', 'bn' => 'আসছি', 'hi' => 'आ रहा हूँ'],
            'is_active' => true,
            'sort_order' => 1,
        ];
    }
}
