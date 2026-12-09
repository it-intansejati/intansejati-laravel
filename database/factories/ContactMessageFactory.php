<?php

namespace Database\Factories;

use App\Models\ContactMessage;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ContactMessage>
 */
class ContactMessageFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->safeEmail(),
            'phone' => null,
            'subject' => fake()->sentence(3),
            'message' => fake()->paragraph(),
            'status' => 'new',
            'handled_by' => null,
            'handled_at' => null,
            'source_url' => null,
            'ip_hash' => null,
        ];
    }
}
