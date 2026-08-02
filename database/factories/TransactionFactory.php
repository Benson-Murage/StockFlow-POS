<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

class TransactionFactory extends Factory
{
    public function definition(): array
    {
        return [
            'sales_id' => \App\Models\Sale::factory(),
            'store_id' => \App\Models\Store::factory(),
            'contact_id' => \App\Models\Contact::factory(),
            'transaction_date' => fake()->dateTimeBetween('-1 month', 'now'),
            'amount' => fake()->randomFloat(2, 10, 500),
            'payment_method' => 'Cash',
            'transaction_type' => 'sale',
            'note' => null,
            'parent_id' => null,
        ];
    }
}