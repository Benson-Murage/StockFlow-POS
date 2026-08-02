<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

class PurchaseFactory extends Factory
{
    public function definition(): array
    {
        return [
            'store_id' => \App\Models\Store::factory(),
            'contact_id' => \App\Models\Contact::factory()->vendor(),
            'purchase_date' => fake()->dateTimeBetween('-1 month', 'now'),
            'total_amount' => fake()->randomFloat(2, 100, 5000),
            'discount' => 0,
            'amount_paid' => 0,
            'payment_status' => 'pending',
            'status' => 'pending',
            'reference_no' => fake()->unique()->bothify('PO-#####'),
        ];
    }
}