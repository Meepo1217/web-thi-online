<?php

namespace Database\Factories;

use App\Enums\ExamStatus;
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
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'subject_id' => Subject::factory(),
            'code' => strtoupper(fake()->unique()->bothify('EX-??-####')),
            'title' => 'Đề kiểm tra '.fake()->words(4, true),
            'description' => fake()->sentence(12),
            'duration' => fake()->randomElement([15, 30, 45, 60, 90]),
            'total_questions' => 0,
            'pass_score' => 5.00,
            'shuffle_questions' => fake()->boolean(80),
            'shuffle_answers' => fake()->boolean(80),
            'status' => ExamStatus::Published->value,
            'created_by' => User::factory(),
        ];
    }

    /**
     * Configure the exam template as a draft.
     */
    public function draft(): static
    {
        return $this->state(fn () => [
            'status' => ExamStatus::Draft->value,
        ]);
    }
}
