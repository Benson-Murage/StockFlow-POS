<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

class ContactFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'phone' => fake()->phoneNumber(),
            'address' => fake()->address(),
            'balance' => 0,
            'loyalty_points' => 0,
            'type' => 'customer',
            'whatsapp' => fake()->phoneNumber(),
        ];
    }

    public function customer(): static
    {
        return $this->state(fn (array $attributes) => [
            'type' => 'customer',
        ]);
    }

    public function vendor(): static
    {
        return $this->state(fn (array $attributes) => [
            'type' => 'vendor',
        ]);
    }
}