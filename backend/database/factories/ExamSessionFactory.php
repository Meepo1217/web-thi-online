<?php

namespace Database\Factories;

use App\Enums\ExamSessionStatus;
use App\Models\Exam;
use App\Models\ExamSession;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ExamSession>
 */
class ExamSessionFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $startTime = now()->subHours(fake()->numberBetween(1, 48));

        return [
            'exam_id' => Exam::factory(),
            'created_by' => User::factory(),
            'title' => 'Ca thi '.fake()->words(3, true),
            'room' => fake()->randomElement(['HA5 - P.302', 'HA6 - P.305', 'A1 - P.201', 'B2 - P.404']),
            'department' => 'KHOA CÔNG NGHỆ THÔNG TIN',
            'session_type' => fake()->randomElement(['official', 'practice']),
            'visibility' => 'private',
            'access_code' => fake()->numerify('######'),
            'duration' => fake()->randomElement([30, 45, 60]),
            'is_unlimited_time' => false,
            'start_time' => $startTime,
            'end_time' => (clone $startTime)->addMinutes(90),
            'max_attempts' => 1,
            'shuffle_questions' => true,
            'shuffle_answers' => true,
            'full_screen_lock' => true,
            'block_tab_switch' => true,
            'max_violations' => 3,
            'auto_submit_on_violation' => true,
            'score_publish_rule' => 'after_session',
            'allow_review_questions' => true,
            'allow_review_solutions' => true,
            'status' => ExamSessionStatus::Ended->value,
        ];
    }

    /**
     * Configure the session as a draft (hidden from students).
     */
    public function draft(): static
    {
        return $this->state(fn () => [
            'status' => 'draft',
        ]);
    }

    /**
     * Configure the session as private (hidden from public student listings).
     */
    public function privateSession(): static
    {
        return $this->state(fn () => [
            'visibility' => 'private',
        ]);
    }

    /**
     * Configure the session as published and currently open.
     */
    public function ongoing(): static
    {
        return $this->state(fn () => [
            'visibility' => 'public',
            'access_code' => null,
            'status' => 'published',
            'start_time' => now()->subHours(2),
            'end_time' => now()->addHours(4),
        ]);
    }

    /**
     * Configure the session as published and scheduled in the future.
     */
    public function upcoming(): static
    {
        return $this->state(fn () => [
            'visibility' => 'public',
            'access_code' => null,
            'status' => 'published',
            'start_time' => now()->addDays(2),
            'end_time' => now()->addDays(3),
        ]);
    }

    /**
     * Configure the session window as already ended in the past.
     */
    public function expiredWindow(): static
    {
        return $this->state(fn () => [
            'visibility' => 'public',
            'access_code' => null,
            'status' => 'published',
            'start_time' => now()->subDays(5),
            'end_time' => now()->subDays(2),
        ]);
    }

    /**
     * Configure the session as explicitly closed.
     */
    public function closed(): static
    {
        return $this->state(fn () => [
            'visibility' => 'public',
            'access_code' => null,
            'status' => 'closed',
        ]);
    }

    /**
     * Configure the session as a practice (trial) room.
     */
    public function practice(int $maxAttempts = 10): static
    {
        return $this->state(fn () => [
            'session_type' => 'practice',
            'max_attempts' => $maxAttempts,
        ]);
    }

    /**
     * Configure the session as an official exam room with strict attempt limits.
     */
    public function official(int $maxAttempts = 1): static
    {
        return $this->state(fn () => [
            'session_type' => 'official',
            'max_attempts' => $maxAttempts,
        ]);
    }
}
