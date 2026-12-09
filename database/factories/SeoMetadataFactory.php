<?php

namespace Database\Factories;

use App\Models\Page;
use App\Models\SeoMetadata;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SeoMetadata>
 */
class SeoMetadataFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'seoable_type' => 'page',
            'seoable_id' => Page::factory(),
            'meta_title' => fake()->sentence(4),
            'meta_description' => fake()->sentence(12),
            'canonical_url' => null,
            'og_title' => null,
            'og_description' => null,
            'og_image_id' => null,
            'robots' => 'index,follow',
        ];
    }
}
