<?php

namespace Database\Factories;

use App\Models\Subject;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Subject>
 */
class SubjectFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'code' => 'SUBJ-'.fake()->unique()->numerify('####'),
            'name' => 'Học phần '.fake()->words(3, true),
            'description' => fake()->sentence(),
        ];
    }
}
