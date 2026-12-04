<?php

namespace Database\Factories;

use App\Models\Branch;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Branch>
 */
class BranchFactory extends Factory
{
    public function definition(): array
    {
        $name = 'PrintShop '.fake()->city();

        return [
            'name' => $name,
            'slug' => Str::slug($name).'-'.fake()->unique()->numberBetween(1, 999),
            'city' => fake()->city(),
            'address' => fake()->address(),
            'phone' => '(031) 5012345',
            'whatsapp' => '6281234567890',
            'operational_hours' => 'Senin - Sabtu, 08:30 - 17:30 WIB',
            'google_maps_url' => null,
            'is_main' => false,
            'sort_order' => 0,
            'is_active' => true,
        ];
    }
}
