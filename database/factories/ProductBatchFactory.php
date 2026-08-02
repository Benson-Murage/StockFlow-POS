<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

class ProductBatchFactory extends Factory
{
    public function definition(): array
    {
        return [
            'product_id' => \App\Models\Product::factory(),
            'batch_number' => fake()->unique()->bothify('BATCH-#####'),
            'expiry_date' => fake()->dateTimeBetween('+1 month', '+1 year'),
            'cost' => fake()->randomFloat(2, 5, 100),
            'price' => fake()->randomFloat(2, 10, 500),
            'is_active' => true,
            'is_featured' => false,
            'discount' => 0,
            'discount_percentage' => 0,
        ];
    }
}