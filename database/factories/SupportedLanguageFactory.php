<?php

namespace Database\Factories;

use App\Models\SupportedLanguage;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SupportedLanguage>
 */
class SupportedLanguageFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'code' => 'en',
            'name' => 'English',
            'native_name' => 'English',
            'is_active' => true,
            'sort_order' => 1,
        ];
    }
}
