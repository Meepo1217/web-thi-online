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
    public function getOverview(): array
    {
        $completedStatuses = [
            ExamResultStatus::Submitted->value,
            ExamResultStatus::AutoSubmitted->value,
            ExamResultStatus::Graded->value,
        ];

        $avgScore = ExamResult::query()
            ->whereIn('status', $completedStatuses)
            ->whereNotNull('score')
            ->avg('score');

        $questionsByDifficulty = Question::query()
            ->selectRaw('difficulty, COUNT(*) as total')
            ->groupBy('difficulty')
            ->pluck('total', 'difficulty')
            ->map(fn ($count): int => (int) $count)
            ->all();

        $recentSessions = ExamSession::query()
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

        return [
            'kpi' => [
                'subjects_count' => Subject::count(),
                'chapters_count' => Chapter::count(),
                'questions_count' => Question::count(),
                'exams_count' => Exam::count(),
                'sessions_count' => ExamSession::count(),
                'ongoing_sessions_count' => ExamSession::where('status', ExamSessionStatus::Ongoing->value)->count(),
                'students_count' => User::where('role', UserRole::Student->value)->count(),
                'submitted_results_count' => ExamResult::whereIn('status', $completedStatuses)->count(),
                'avg_score' => $avgScore !== null ? round((float) $avgScore, 2) : null,
                'total_violations_count' => ExamViolation::count(),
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
