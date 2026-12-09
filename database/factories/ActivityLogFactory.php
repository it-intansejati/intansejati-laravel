<?php

namespace Database\Factories;

use App\Models\ActivityLog;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ActivityLog>
 */
class ActivityLogFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'causer_id' => null,
            'subject_type' => null,
            'subject_id' => null,
            'action' => 'test.action',
            'description' => fake()->sentence(),
            'properties' => null,
            'ip_address_masked' => '192.0.2.0',
            'user_agent' => null,
        ];
    }
}
