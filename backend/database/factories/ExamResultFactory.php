<?php

namespace Database\Factories;

use App\Enums\ExamResultStatus;
use App\Models\Exam;
use App\Models\ExamResult;
use App\Models\ExamSession;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ExamResult>
 */
class ExamResultFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $startedAt = now()->subMinutes(fake()->numberBetween(20, 60));

        return [
            'exam_session_id' => ExamSession::factory(),
            'exam_id' => Exam::factory(),
            'user_id' => User::factory(),
            'attempt_number' => 1,
            'score' => fake()->randomFloat(2, 3, 10),
            'status' => ExamResultStatus::Submitted->value,
            'started_at' => $startedAt,
            'submitted_at' => (clone $startedAt)->addMinutes(fake()->numberBetween(10, 40)),
            'ip_address' => fake()->ipv4(),
            'user_agent' => fake()->userAgent(),
            'violation_count' => 0,
        ];
    }

    /**
     * Configure the exam result as submitted with an optional score.
     */
    public function submitted(float $score = 8.00): static
    {
        return $this->state(fn () => [
            'status' => 'submitted',
            'score' => $score,
            'started_at' => now()->subMinutes(40),
            'submitted_at' => now()->subMinutes(5),
        ]);
    }

    /**
     * Configure the exam result as still in progress.
     */
    public function inProgress(): static
    {
        return $this->state(fn () => [
            'status' => 'in_progress',
            'score' => null,
            'started_at' => now()->subMinutes(10),
            'submitted_at' => null,
        ]);
    }

    /**
     * Configure the exam result as auto-submitted by timeout or violation threshold.
     */
    public function autoSubmitted(): static
    {
        return $this->state(fn () => [
            'status' => 'auto_submitted',
            'started_at' => now()->subMinutes(50),
            'submitted_at' => now()->subMinutes(5),
        ]);
    }
}
