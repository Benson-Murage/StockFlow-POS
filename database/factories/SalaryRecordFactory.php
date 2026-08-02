<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

class SalaryRecordFactory extends Factory
{
    public function definition(): array
    {
        return [
            'employee_id' => \App\Models\Employee::factory(),
            'salary_date' => fake()->dateTimeBetween('-3 months', 'now'),
            'basic_salary' => fake()->randomFloat(2, 800, 3000),
            'allowances' => fake()->randomFloat(2, 0, 500),
            'deductions' => fake()->randomFloat(2, 0, 300),
            'gross_salary' => 0,
            'net_salary' => fake()->randomFloat(2, 800, 3000),
            'salary_from' => 'monthly',
            'store_id' => \App\Models\Store::factory(),
            'remarks' => null,
            'adjusts_balance' => false,
        ];
    }
}