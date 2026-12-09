<?php

namespace Database\Factories;

use App\Models\Rfq;
use App\Models\RfqActivity;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<RfqActivity>
 */
class RfqActivityFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'rfq_id' => Rfq::factory(),
            'user_id' => null,
            'activity_type' => RfqActivity::CREATED,
            'old_value' => null,
            'new_value' => 'new',
            'note' => null,
        ];
    }
}
