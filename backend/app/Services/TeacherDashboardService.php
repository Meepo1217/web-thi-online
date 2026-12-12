<?php

namespace App\Services;

use App\Enums\ExamResultStatus;
use App\Enums\ExamSessionStatus;
use App\Enums\UserRole;
use App\Models\Chapter;
use App\Models\Exam;
use App\Models\ExamResult;
use App\Models\ExamSession;
use App\Models\ExamViolation;
use App\Models\Question;
use App\Models\Subject;
use App\Models\User;

class TeacherDashboardService extends BaseService
{
    /**
     * @return array<string, mixed>
     */
    public function getOverview(User $actor): array
    {
        $completedStatuses = [
            ExamResultStatus::Submitted->value,
            ExamResultStatus::AutoSubmitted->value,
            ExamResultStatus::Graded->value,
        ];

        $resultsQuery = ExamResult::query()->when(! $this->isAdmin($actor), function ($query) use ($actor): void {
            $query->whereHas('session', function ($sessionQuery) use ($actor): void {
                $sessionQuery->visibleTo($actor);
            });
        });

        $avgScore = (clone $resultsQuery)
            ->whereIn('status', $completedStatuses)
            ->whereNotNull('score')
            ->avg('score');

        $questionsByDifficulty = Question::query()
            ->visibleTo($actor)
            ->selectRaw('difficulty, COUNT(*) as total')
            ->groupBy('difficulty')
            ->pluck('total', 'difficulty')
            ->map(fn ($count): int => (int) $count)
            ->all();

        $recentSessions = ExamSession::query()
            ->visibleTo($actor)
            ->with(['exam:id,code,title'])
            ->withCount([
                'results',
                'results as violation_students_count' => function ($query): void {
                    $query->where('violation_count', '>', 0);
                },
            ])
            ->latest('id')
            ->limit(5)
            ->get()
            ->map(fn (ExamSession $session): array => [
                'id' => $session->id,
                'title' => $session->title,
                'room' => $session->room,
                'status' => $session->status,
                'start_time' => $session->start_time?->toISOString(),
                'end_time' => $session->end_time?->toISOString(),
                'exam' => $session->exam ? [
                    'id' => $session->exam->id,
                    'code' => $session->exam->code,
                    'title' => $session->exam->title,
                ] : null,
                'results_count' => (int) $session->results_count,
                'violation_students_count' => (int) $session->violation_students_count,
            ])
            ->all();

        $totalViolationsCount = ExamViolation::query()
            ->when(! $this->isAdmin($actor), function ($query) use ($actor): void {
                $query->whereHas('examResult.session', function ($sessionQuery) use ($actor): void {
                    $sessionQuery->visibleTo($actor);
                });
            })
            ->count();

        return [
            'kpi' => [
                'subjects_count' => Subject::count(),
                'chapters_count' => Chapter::count(),
                'questions_count' => Question::query()->visibleTo($actor)->count(),
                'exams_count' => Exam::query()->visibleTo($actor)->count(),
                'sessions_count' => ExamSession::query()->visibleTo($actor)->count(),
                'ongoing_sessions_count' => ExamSession::query()
                    ->visibleTo($actor)
                    ->where('status', ExamSessionStatus::Ongoing->value)
                    ->count(),
                'students_count' => User::where('role', UserRole::Student->value)->count(),
                'submitted_results_count' => (clone $resultsQuery)->whereIn('status', $completedStatuses)->count(),
                'avg_score' => $avgScore !== null ? round((float) $avgScore, 2) : null,
                'total_violations_count' => $totalViolationsCount,
            ],
            'questions_by_difficulty' => [
                'easy' => $questionsByDifficulty['easy'] ?? 0,
                'medium' => $questionsByDifficulty['medium'] ?? 0,
                'hard' => $questionsByDifficulty['hard'] ?? 0,
            ],
            'recent_sessions' => $recentSessions,
        ];
    }
}
