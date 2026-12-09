<?php

namespace Database\Factories;

use App\Models\ManufacturingItem;
use App\Models\ManufacturingSection;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<ManufacturingItem>
 */
class ManufacturingItemFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $title = fake()->unique()->words(3, true);

        return [
            'section_id' => ManufacturingSection::factory(),
            'title' => Str::title($title),
            'slug' => Str::slug($title),
            'description' => fake()->sentence(),
            'status' => 'draft',
            'sort_order' => 0,
        ];
    }
}
