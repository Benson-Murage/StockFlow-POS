<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

class EmployeeFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'contact_number' => fake()->phoneNumber(),
            'address' => fake()->address(),
            'joined_at' => fake()->dateTimeBetween('-2 years', 'now'),
            'salary' => fake()->randomFloat(2, 1000, 5000),
            'salary_frequency' => 'monthly',
            'role' => 'cashier',
            'status' => 'active',
            'gender' => fake()->randomElement(['male', 'female']),
            'balance' => 0,
            'store_id' => \App\Models\Store::factory(),
        ];
    }
}