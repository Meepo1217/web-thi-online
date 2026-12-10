<?php

namespace Database\Factories;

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
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'exam_session_id' => ExamSession::factory(),
            'exam_id' => Exam::factory(),
            'user_id' => User::factory(),
            'attempt_number' => 1,
            'score' => 8.00,
            'status' => 'submitted',
            'started_at' => now()->subMinutes(40),
            'submitted_at' => now()->subMinutes(5),
            'ip_address' => '127.0.0.1',
            'user_agent' => 'PHPUnit Test Agent',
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
