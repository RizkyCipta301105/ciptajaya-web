<?php

namespace Database\Factories;

use App\Models\Expense;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Hanya untuk test. Seeder sengaja tidak membuat pengeluaran.
 *
 * @extends Factory<Expense>
 */
class ExpenseFactory extends Factory
{
    public function definition(): array
    {
        return [
            'spent_on' => now('Asia/Jakarta')->toDateString(),
            'category' => $this->faker->randomElement(array_keys(Expense::categoryLabels())),
            'amount' => $this->faker->numberBetween(1, 500) * 1000,
            'notes' => null,
        ];
    }
}
