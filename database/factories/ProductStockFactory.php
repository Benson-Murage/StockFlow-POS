<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

class ProductStockFactory extends Factory
{
    public function definition(): array
    {
        return [
            'store_id' => \App\Models\Store::factory(),
            'batch_id' => \App\Models\ProductBatch::factory(),
            'product_id' => \App\Models\Product::factory(),
            'quantity' => 100,
        ];
    }
}