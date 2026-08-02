<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

class SaleItemFactory extends Factory
{
    public function definition(): array
    {
        return [
            'sale_id' => \App\Models\Sale::factory(),
            'product_id' => \App\Models\Product::factory(),
            'batch_id' => \App\Models\ProductBatch::factory(),
            'quantity' => fake()->numberBetween(1, 10),
            'unit_price' => fake()->randomFloat(2, 5, 200),
            'unit_cost' => fake()->randomFloat(2, 2, 100),
            'discount' => 0,
            'flat_discount' => 0,
            'sale_date' => fake()->date(),
            'is_free' => false,
            'free_quantity' => 0,
            'item_type' => 'product',
        ];
    }
}