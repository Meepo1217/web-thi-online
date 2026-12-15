<?php

namespace Database\Factories;

use App\Models\Subject;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Subject>
 */
class SubjectFactory extends Factory
{
    public function definition(): array
    {
        return [
            'code' => strtoupper(fake()->unique()->bothify('SUB###')),
            'name' => fake()->words(3, true),
            'description' => fake()->sentence(12),
            'created_by' => User::factory(),
        ];
    }
}
