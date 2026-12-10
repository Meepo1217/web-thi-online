<?php

namespace Database\Factories;

use App\Enums\QuestionDifficulty;
use App\Models\Answer;
use App\Models\Chapter;
use App\Models\Question;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Question>
 */
class QuestionFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'subject_id' => Subject::factory(),
            'chapter_id' => Chapter::factory(),
            'content' => rtrim(fake()->sentence(12), '.').'?',
            'type' => 'single_choice',
            'difficulty' => fake()->randomElement([
                QuestionDifficulty::Easy->value,
                QuestionDifficulty::Medium->value,
                QuestionDifficulty::Hard->value,
            ]),
            'image' => null,
            'explanation' => fake()->sentence(15),
            'created_by' => User::factory(),
            'status' => 'active',
        ];
    }

    /**
     * Tự động tạo kèm đúng 4 đáp án (1 đáp án đúng, 3 đáp án sai).
     */
    public function withFourAnswers(): static
    {
        return $this->afterCreating(function (Question $question): void {
            $correctOrder = fake()->numberBetween(1, 4);

            foreach (range(1, 4) as $order) {
                Answer::factory()->for($question)->create([
                    'is_correct' => $order === $correctOrder,
                    'order' => $order,
                ]);
            }
        });
    }
}
