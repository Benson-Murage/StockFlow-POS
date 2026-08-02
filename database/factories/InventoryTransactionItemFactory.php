<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

class InventoryTransactionItemFactory extends Factory
{
    public function definition(): array
    {
        return [
            'inventory_transaction_id' => \App\Models\InventoryTransaction::factory(),
            'inventory_item_id' => \App\Models\InventoryItem::factory(),
            'quantity' => fake()->numberBetween(1, 20),
            'cost' => fake()->randomFloat(2, 1, 50),
            'transaction_date' => fake()->date(),
        ];
    }
}