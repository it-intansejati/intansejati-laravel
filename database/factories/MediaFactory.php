<?php

namespace Database\Factories;

use App\Models\Media;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Media>
 */
class MediaFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $storedName = Str::lower(Str::random(40)).'.jpg';

        return [
            'disk' => 'public',
            'path' => 'media/'.now()->format('Y/m').'/'.$storedName,
            'original_name' => fake()->word().'.jpg',
            'stored_name' => $storedName,
            'mime_type' => 'image/jpeg',
            'size_bytes' => fake()->numberBetween(10_000, 2_000_000),
            'checksum' => hash('sha256', $storedName),
            'alt_text' => fake()->sentence(4),
            'caption' => null,
            'width' => 1200,
            'height' => 800,
            'uploaded_by' => null,
        ];
    }
}
