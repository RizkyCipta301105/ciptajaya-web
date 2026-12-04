<?php

namespace Database\Factories;

use App\Models\PriceTier;
use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PriceTier>
 */
class PriceTierFactory extends Factory
{
    public function definition(): array
    {
        return [
            'product_id' => Product::factory(),
            'min_qty' => 1,
            'max_qty' => 9,
            'unit_price' => 10000,
        ];
    }
}
