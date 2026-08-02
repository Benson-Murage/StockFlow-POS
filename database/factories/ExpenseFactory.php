<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

class ExpenseFactory extends Factory
{
    public function definition(): array
    {
        return [
            'description' => fake()->sentence(),
            'amount' => fake()->randomFloat(2, 10, 500),
            'expense_date' => fake()->dateTimeBetween('-1 month', 'now'),
            'store_id' => \App\Models\Store::factory(),
            'source' => 'drawer',
        ];
    }
}