<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

class StoreFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => fake()->company(),
            'address' => fake()->address(),
            'contact_number' => fake()->phoneNumber(),
            'sale_prefix' => fake()->unique()->bothify('ST-####'),
            'current_sale_number' => 0,
        ];
    }
}