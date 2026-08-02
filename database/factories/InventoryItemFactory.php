<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

class InventoryItemFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => fake()->words(3, true),
            'batch_number' => fake()->unique()->bothify('INV-#####'),
            'unit_type' => 'pcs',
            'alert_quantity' => 10,
            'cost' => fake()->randomFloat(2, 1, 100),
        ];
    }
}