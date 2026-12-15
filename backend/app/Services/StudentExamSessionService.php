<?php

namespace App\Services;

use App\Models\ExamResult;
use App\Models\ExamSession;
use App\Models\User;
use App\Repositories\Contracts\ExamSessionRepositoryInterface;
use Carbon\CarbonInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class StudentExamSessionService extends BaseService
{
    /**
     * Create a new exam session service instance.
     */
    public function __construct(
        private readonly ExamSessionRepositoryInterface $examSessionRepository,
    ) {}

    /**
     * List visible exam sessions for the authenticated student.
     *
     * @param  array{search?: string|null, filter?: string, availability?: string, per_page?: int}  $filters
     * @return LengthAwarePaginator<int, ExamSession>
     */
    public function listSessionsForStudent(User $student, array $filters): LengthAwarePaginator
    {
        return $this->examSessionRepository->paginateVisibleForStudent($student, $filters, now());
    }

    /**
     * Retrieve a single visible exam session for the authenticated student.
     */
    public function getSessionDetailForStudent(int $examSessionId, User $student): ?ExamSession
    {
        return $this->examSessionRepository->findVisibleForStudent($examSessionId, $student, now());
    }

    /**
     * Compute student-specific eligibility, attempt counters, and latest result summary for a session.
     *
     * @return array{
     *     availability_status: string,
     *     category: string,
     *     attempts_used: int,
     *     completed_attempts_count: int,
     *     attempts_remaining: ?int,
     *     has_in_progress_attempt: bool,
     *     in_progress_attempt_id: ?int,
     *     can_start: bool,
     *     start_block_reason: ?string,
     *     latest_attempt: ?ExamResult
     * }
     */
    public static function buildStudentSessionState(ExamSession $session, ?CarbonInterface $now = null): array
    {
        $referenceTime = $now ?? now();
        $availabilityStatus = $session->resolveAvailabilityStatus($referenceTime);
        $results = $session->relationLoaded('results') ? $session->results : collect();

        $durationMinutes = $session->effectiveDurationMinutes();

        $hasTeacherBlockedAttempt = $results->contains(
            fn (ExamResult $result): bool => $result->status === 'disqualified'
        );

        /** @var ExamResult|null $inProgressResult */
        $inProgressResult = $availabilityStatus === 'open'
            ? $results->first(function (ExamResult $result) use ($session, $durationMinutes, $referenceTime): bool {
                if ($result->status !== 'in_progress') {
                    return false;
                }

                $deadline = self::resolveAttemptDeadline($result, $session, $durationMinutes);

                return $deadline === null || $deadline->gt($referenceTime);
            })
            : null;

        $completedResults = $results->filter(fn (ExamResult $result): bool => $result->isCompleted());
        $completedCount = $completedResults->count();
        $attemptsUsed = $results->count();
        $maxAttempts = $session->max_attempts > 0 ? $session->max_attempts : null;
        $attemptsRemaining = $maxAttempts === null ? null : max(0, $maxAttempts - $attemptsUsed);

        $hasInProgress = $inProgressResult !== null;
        $canStartNew = $availabilityStatus === 'open'
            && ! $hasTeacherBlockedAttempt
            && ($maxAttempts === null || $attemptsUsed < $maxAttempts);
        $canStart = $hasInProgress || $canStartNew;

        $startBlockReason = null;
        if (! $canStart) {
            $startBlockReason = match (true) {
                $availabilityStatus === 'upcoming' => 'Bài thi chưa đến thời gian mở phòng.',
                $availabilityStatus === 'closed' => 'Phòng thi đã thu bài / đóng, không thể làm bài được nữa.',
                $hasTeacherBlockedAttempt => 'Bạn đã bị đình chỉ thi tại phòng thi này.',
                $maxAttempts !== null && $attemptsUsed >= $maxAttempts => 'Bạn đã sử dụng hết số lượt làm bài cho phép.',
                default => 'Không thể bắt đầu bài thi ở thời điểm hiện tại.',
            };
        }

        $category = match (true) {
            $completedCount > 0 && ! $canStart => 'completed',
            $session->session_type === 'practice' => 'trial',
            $availabilityStatus === 'upcoming' => 'upcoming',
            $availabilityStatus === 'open' => 'ongoing',
            default => 'closed',
        };

        /** @var ExamResult|null $latestResult */
        $latestResult = $completedResults
            ->sortByDesc(fn (ExamResult $result): int => $result->submitted_at?->getTimestamp() ?? 0)
            ->first();

        return [
            'availability_status' => $availabilityStatus,
            'category' => $category,
            'attempts_used' => $attemptsUsed,
            'completed_attempts_count' => $completedCount,
            'attempts_remaining' => $attemptsRemaining,
            'has_in_progress_attempt' => $hasInProgress,
            'in_progress_attempt_id' => $inProgressResult?->id,
            'can_start' => $canStart,
            'start_block_reason' => $startBlockReason,
            'latest_attempt' => $latestResult,
        ];
    }

    /**
     * Resolve the server-enforced deadline for an attempt: min(started_at + duration, end_time).
     */
    public static function resolveAttemptDeadline(
        ExamResult $result,
        ExamSession $session,
        int $durationMinutes,
    ): ?CarbonInterface {
        $durationDeadline = ! $session->is_unlimited_time && $result->started_at !== null
            ? $result->started_at->copy()->addMinutes($durationMinutes)
            : null;

        if ($durationDeadline !== null && $session->end_time !== null) {
            return $durationDeadline->lt($session->end_time) ? $durationDeadline : $session->end_time;
        }

        return $durationDeadline ?? $session->end_time;
    }
}
