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
}
