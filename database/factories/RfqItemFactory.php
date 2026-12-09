<?php

namespace Database\Factories;

use App\Models\Rfq;
use App\Models\RfqItem;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<RfqItem>
 */
class RfqItemFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'rfq_id' => Rfq::factory(),
            'product_id' => null,
            'product_name' => fake()->words(3, true),
            'product_sku' => null,
            'quantity' => fake()->randomFloat(3, 1, 1000),
            'unit' => 'pcs',
            'specifications_snapshot' => null,
            'target_date' => null,
        ];
    }
}
