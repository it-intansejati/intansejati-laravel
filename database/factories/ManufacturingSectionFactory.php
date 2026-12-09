<?php

namespace Database\Factories;

use App\Models\ManufacturingSection;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<ManufacturingSection>
 */
class ManufacturingSectionFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $title = fake()->unique()->words(2, true);

        return [
            'title' => Str::title($title),
            'slug' => Str::slug($title),
            'description' => fake()->sentence(),
            'status' => 'draft',
            'sort_order' => 0,
        ];
    }
}
