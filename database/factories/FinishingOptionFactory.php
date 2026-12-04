<?php

namespace Database\Factories;

use App\Models\FinishingOption;
use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<FinishingOption>
 */
class FinishingOptionFactory extends Factory
{
    public function definition(): array
    {
        return [
            'product_id' => Product::factory(),
            'group_name' => 'Laminasi',
            'name' => 'Tanpa Laminasi',
            'price_type' => 'per_unit',
            'price' => 0,
            'is_default' => true,
            'sort_order' => 0,
            'is_active' => true,
        ];
    }
}
