<?php

namespace Database\Factories;

use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ProductVariant>
 */
class ProductVariantFactory extends Factory
{
    public function definition(): array
    {
        return [
            'product_id' => Product::factory(),
            'name' => 'Standar',
            'sku_suffix' => 'STD',
            'price_delta' => 0,
            'stock' => null,
            'is_default' => true,
            'sort_order' => 0,
            'is_active' => true,
        ];
    }
}
