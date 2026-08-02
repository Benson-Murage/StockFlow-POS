<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

class ChargeFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => fake()->word(),
            'charge_type' => fake()->randomElement(['tax', 'service_charge', 'delivery_fee', 'discount', 'gratuity', 'custom']),
            'rate_value' => fake()->randomFloat(2, 5, 15),
            'rate_type' => 'percentage',
            'description' => fake()->sentence(),
            'is_active' => true,
            'is_default' => false,
        ];
    }
}