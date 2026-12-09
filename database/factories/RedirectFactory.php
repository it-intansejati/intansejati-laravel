<?php

namespace Database\Factories;

use App\Models\Redirect;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * old_url_hash is filled by the Redirect model on save.
 *
 * @extends Factory<Redirect>
 */
class RedirectFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'old_url' => '/'.fake()->unique()->slug(3),
            'new_url' => '/'.fake()->slug(2),
            'method' => 'GET',
            'status_code' => 301,
            'is_active' => true,
            'hit_count' => 0,
        ];
    }

    public function gone(): static
    {
        return $this->state(fn (array $attributes) => [
            'status_code' => 410,
            'new_url' => null,
        ]);
    }
}
