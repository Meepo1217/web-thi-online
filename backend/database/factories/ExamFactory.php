<?php

namespace Database\Factories;

use App\Models\Exam;
use App\Models\Subject;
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
            'subject_id' => Subject::factory(),
            'code' => 'EXAM-'.fake()->unique()->numerify('#####'),
            'title' => 'Đề thi '.fake()->words(4, true),
            'description' => fake()->sentence(),
            'duration' => 45,
            'total_questions' => 0,
            'pass_score' => 5.00,
            'shuffle_questions' => false,
            'shuffle_answers' => false,
            'status' => 'published',
            'created_by' => null,
        ];
    }

    /**
     * Configure the exam template as a draft.
     */
    public function draft(): static
    {
        return $this->state(fn () => [
            'status' => 'draft',
        ]);
    }
}
