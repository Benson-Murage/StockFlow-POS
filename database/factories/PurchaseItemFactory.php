<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

class PurchaseItemFactory extends Factory
{
    public function definition(): array
    {
        return [
            'purchase_id' => \App\Models\Purchase::factory(),
            'product_id' => \App\Models\Product::factory(),
            'batch_id' => \App\Models\ProductBatch::factory(),
            'quantity' => fake()->numberBetween(1, 50),
            'unit_price' => fake()->randomFloat(2, 10, 500),
            'unit_cost' => fake()->randomFloat(2, 5, 250),
            'discount' => 0,
            'purchase_date' => fake()->date(),
        ];
    }
}