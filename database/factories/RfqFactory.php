<?php

namespace Database\Factories;

use App\Enums\RfqStatus;
use App\Models\Rfq;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * Test data only. Real RFQ numbers are assigned by the submission service (spec 23 §8).
 *
 * @extends Factory<Rfq>
 */
class RfqFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'rfq_number' => 'RFQ-'.now()->year.'-T'.Str::upper(Str::random(10)),
            'company_name' => fake()->company(),
            'contact_name' => fake()->name(),
            'email' => fake()->safeEmail(),
            'phone' => fake()->numerify('08##########'),
            'country' => 'Indonesia',
            'message' => fake()->sentence(),
            'status' => RfqStatus::New,
            'assigned_user_id' => null,
            'internal_notes' => null,
            'source_url' => null,
            'ip_hash' => null,
            'requested_at' => now(),
        ];
    }
}
