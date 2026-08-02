<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

class InventoryItemStoreFactory extends Factory
{
    public function definition(): array
    {
        return [
            'inventory_item_id' => \App\Models\InventoryItem::factory(),
            'store_id' => \App\Models\Store::factory(),
            'quantity' => 50,
        ];
    }
}