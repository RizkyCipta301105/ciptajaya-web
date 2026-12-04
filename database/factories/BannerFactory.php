<?php

namespace Database\Factories;

use App\Models\Banner;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Banner>
 */
class BannerFactory extends Factory
{
    public function definition(): array
    {
        return [
            'title' => fake()->sentence(4),
            'subtitle' => fake()->sentence(8),
            'badge_text' => 'PROMO CETAK',
            'image_path' => '/images/banners/banner-1.svg',
            'cta_text' => 'Lihat Produk',
            'cta_url' => '/katalog',
            'sort_order' => 0,
            'is_active' => true,
        ];
    }
}
