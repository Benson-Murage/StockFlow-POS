<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

class InventoryTransactionFactory extends Factory
{
    public function definition(): array
    {
        return [
            'store_id' => \App\Models\Store::factory(),
            'transaction_type' => 'purchase',
            'reason' => 'Purchase',
            'transaction_date' => fake()->dateTimeBetween('-1 month', 'now'),
            'total' => 0,
            'created_by' => \App\Models\User::factory(),
        ];
    }
}