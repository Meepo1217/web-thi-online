<?php

namespace Database\Factories;

use App\Models\Question;
use App\Models\Subject;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Question>
 */
class QuestionFactory extends Factory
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
            'chapter_id' => null,
            'content' => fake()->sentence(12).'?',
            'type' => 'single_choice',
            'difficulty' => 'medium',
            'image' => null,
            'explanation' => fake()->sentence(14),
            'created_by' => null,
            'status' => 'active',
        ];
    }
}
