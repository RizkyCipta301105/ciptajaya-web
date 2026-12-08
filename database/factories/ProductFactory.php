<?php

namespace Database\Factories;

use App\Models\Category;
use App\Models\Product;
use App\Models\Subcategory;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Product>
 */
class ProductFactory extends Factory
{
    public function definition(): array
    {
        $name = ucfirst(fake()->unique()->words(3, true));

        return [
            'category_id' => Category::factory(),
            'subcategory_id' => Subcategory::factory(),
            'name' => $name,
            'slug' => Str::slug($name).'-'.fake()->unique()->numberBetween(100, 9999),
            'sku' => 'PRT-'.fake()->unique()->numerify('####'),
            'short_description' => fake()->sentence(),
            'description' => fake()->paragraphs(2, true),
            'pricing_type' => Product::PRICING_SATUAN,
            'unit_label' => 'pcs',
            'base_price' => fake()->numberBetween(5000, 150000),
            'min_order' => 1,
            'min_width' => null,
            'min_length' => null,
            'min_area' => null,
            'lead_time_days' => 2,
            'weight_grams' => 250,
            'thumbnail' => '/images/products/product-card.svg',
            'gallery' => ['/images/products/product-card.svg'],
            'file_guidelines' => 'Format PDF/CDR/AI/JPG resolusi min 300 DPI, mode warna CMYK, bleed 3mm.',
            'is_featured' => false,
            'sold_count' => fake()->numberBetween(10, 500),
            'sort_order' => 0,
            'is_active' => true,
        ];
    }

    public function partnerMade(): static
    {
        return $this->state(fn (): array => ['is_partner_made' => true]);
    }

    public function meteran(): static
    {
        return $this->state(fn (array $attributes): array => [
            'pricing_type' => Product::PRICING_METERAN,
            'unit_label' => 'm²',
            'min_width' => 0.50,
            'min_length' => 0.50,
            'min_area' => 1.00,
        ]);
    }
}
