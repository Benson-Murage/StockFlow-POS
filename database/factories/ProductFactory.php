<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

class ProductFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => fake()->productName(),
            'description' => fake()->sentence(),
            'sku' => fake()->unique()->bothify('SKU-#####'),
            'barcode' => fake()->unique()->ean13(),
            'unit' => 'pcs',
            'quantity' => 100,
            'alert_quantity' => 10,
            'is_stock_managed' => true,
            'is_active' => true,
            'product_type' => 'normal',
        ];
    }
}