<?php

namespace Database\Factories;

use App\Models\Setting;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Setting>
 */
class SettingFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'key_name' => 'test.'.fake()->unique()->lexify('????????'),
            'value' => fake()->word(),
            'value_type' => 'string',
            'group_name' => 'test',
            'description' => null,
            'is_public' => false,
            'updated_by' => null,
        ];
    }
}
