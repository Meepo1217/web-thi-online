<?php

namespace Database\Factories;

use App\Models\Chapter;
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
        $subject = Subject::factory();

        return [
            'subject_id' => $subject,
            'chapter_id' => Chapter::factory()->for($subject),
            'content' => fake()->sentence(),
            'type' => 'single_choice',
            'difficulty' => 'medium',
            'explanation' => fake()->paragraph(),
            'status' => 'active',
        ];
    }
}
