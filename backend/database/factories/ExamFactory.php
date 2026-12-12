<?php

namespace Database\Factories;

use App\Models\Exam;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Exam>
 */
class ExamFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'code' => fake()->unique()->bothify('EXAM-####'),
            'name' => fake()->sentence(4),
            'subject_id' => Subject::factory(),
            'created_by' => User::factory(),
            'description' => fake()->optional()->paragraph(),
            'duration_minutes' => 90,
            'question_count' => 40,
            'attempts' => 0,
            'status' => 'upcoming',
            'privacy' => 'private',
            'password_enabled' => false,
            'password' => null,
            'settings' => [],
            'question_items' => [],
            'starts_at' => now()->addDay(),
            'ends_at' => now()->addDays(2),
        ];
    }
}
