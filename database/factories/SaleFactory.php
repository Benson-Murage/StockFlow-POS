<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

class SaleFactory extends Factory
{
    public function definition(): array
    {
        return [
            'invoice_number' => fake()->unique()->bothify('INV-#####'),
            'store_id' => \App\Models\Store::factory(),
            'contact_id' => \App\Models\Contact::factory(),
            'sale_date' => fake()->dateTimeBetween('-1 month', 'now'),
            'total_amount' => fake()->randomFloat(2, 10, 1000),
            'discount' => 0,
            'amount_received' => 0,
            'profit_amount' => 0,
            'status' => 'completed',
            'payment_status' => 'completed',
            'sale_type' => 'sale',
            'created_by' => \App\Models\User::factory(),
        ];
    }
}