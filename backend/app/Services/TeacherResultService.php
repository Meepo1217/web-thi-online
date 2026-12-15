<?php

namespace App\Services;

use App\Enums\ExamResultStatus;
use App\Models\ExamResult;
use App\Models\ExamSession;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class TeacherResultService extends BaseService
{
    /**
     * @param  array<string, mixed>  $filters
     */
    public function paginateSessionSummaries(User $actor, array $filters = []): LengthAwarePaginator
    {
        $perPage = min(max((int) ($filters['per_page'] ?? 15), 1), 100);
        $search = trim((string) ($filters['search'] ?? ''));

        $completedStatuses = [
            ExamResultStatus::Submitted->value,
            ExamResultStatus::AutoSubmitted->value,
            ExamResultStatus::Graded->value,
        ];

        $paginator = ExamSession::query()
            ->visibleTo($actor)
            ->with(['exam:id,subject_id,code,title,pass_score,total_questions', 'exam.subject:id,code,name'])
            ->withCount([
                'results',
                'results as submitted_count' => function ($query) use ($completedStatuses): void {
                    $query->whereIn('status', $completedStatuses);
                },
                'results as violation_students_count' => function ($query): void {
                    $query->where('violation_count', '>', 0);
                },
            ])
            ->withAvg([
                'results as avg_score' => function ($query) use ($completedStatuses): void {
                    $query->whereIn('status', $completedStatuses)->whereNotNull('score');
                },
            ], 'score')
            ->withMax([
                'results as max_score' => function ($query) use ($completedStatuses): void {
                    $query->whereIn('status', $completedStatuses)->whereNotNull('score');
                },
            ], 'score')
            ->when(isset($filters['status']) && $filters['status'] !== '', function ($query) use ($filters): void {
                $query->where('status', (string) $filters['status']);
            })
            ->when(isset($filters['exam_id']) && $filters['exam_id'] !== '', function ($query) use ($filters): void {
                $query->where('exam_id', (int) $filters['exam_id']);
            })
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($subQuery) use ($search): void {
                    $subQuery->whereLike('title', "%{$search}%")
                        ->orWhereLike('room', "%{$search}%");
                });
            })
            ->latest('id')
            ->paginate($perPage);

        $sessionIds = $paginator->getCollection()->pluck('id')->all();
        $passedCountsBySession = [];

        if ($sessionIds !== []) {
            $passedRows = ExamResult::query()
                ->join('exams', 'exams.id', '=', 'exam_results.exam_id')
                ->whereIn('exam_results.exam_session_id', $sessionIds)
                ->whereIn('exam_results.status', $completedStatuses)
                ->whereNotNull('exam_results.score')
                ->whereColumn('exam_results.score', '>=', 'exams.pass_score')
                ->selectRaw('exam_results.exam_session_id, COUNT(*) as passed_count')
                ->groupBy('exam_results.exam_session_id')
                ->pluck('passed_count', 'exam_session_id')
                ->all();

            $passedCountsBySession = $passedRows;
        }

        $paginator->getCollection()->transform(function (ExamSession $session) use ($passedCountsBySession): array {
            $submittedCount = (int) ($session->submitted_count ?? 0);
            $passedCount = (int) ($passedCountsBySession[$session->id] ?? 0);
            $passRate = $submittedCount > 0 ? round(($passedCount / $submittedCount) * 100, 1) : 0.0;

            return [
                'id' => $session->id,
                'exam_id' => $session->exam_id,
                'title' => $session->title,
                'room' => $session->room,
                'department' => $session->department,
                'session_type' => $session->session_type,
                'status' => $session->status,
                'duration' => $session->duration,
                'start_time' => $session->start_time?->toISOString(),
                'end_time' => $session->end_time?->toISOString(),
                'exam' => $session->exam ? [
                    'id' => $session->exam->id,
                    'code' => $session->exam->code,
                    'title' => $session->exam->title,
                    'subject_name' => $session->exam->subject?->name,
                    'pass_score' => (float) $session->exam->pass_score,
                    'total_questions' => $session->exam->total_questions,
                ] : null,
                'stats' => [
                    'total_attempts' => (int) ($session->results_count ?? 0),
                    'submitted_count' => $submittedCount,
                    'passed_count' => $passedCount,
                    'pass_rate' => $passRate,
                    'avg_score' => $session->avg_score !== null ? round((float) $session->avg_score, 2) : null,
                    'max_score' => $session->max_score !== null ? round((float) $session->max_score, 2) : null,
                    'violation_students_count' => (int) ($session->violation_students_count ?? 0),
                ],
            ];
        });

        return $paginator;
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    public function paginateResultsBySession(User $actor, ExamSession $session, array $filters = []): LengthAwarePaginator
    {
        $canAccessSession = ExamSession::query()
            ->visibleTo($actor)
            ->whereKey($session->id)
            ->exists();

        if (! $canAccessSession) {
            throw new AuthorizationException('Bạn không có quyền xem kết quả của ca thi này.');
        }

        $perPage = min(max((int) ($filters['per_page'] ?? 15), 1), 100);
        $search = trim((string) ($filters['search'] ?? ''));

        return ExamResult::query()
            ->where('exam_session_id', $session->id)
            ->with([
                'user:id,name,email,student_code,class_room',
                'exam:id,code,title,pass_score,total_questions',
                'session:id,title,room,duration',
            ])
            ->withCount([
                'violations',
                'resultQuestions',
                'studentAnswers as correct_answers_count' => function ($query): void {
                    $query->where('is_correct', true);
                },
                'studentAnswers as wrong_answers_count' => function ($query): void {
                    $query->where('is_correct', false)->whereNotNull('answer_id');
                },
            ])
            ->when(isset($filters['status']) && $filters['status'] !== '', function ($query) use ($filters): void {
                $query->where('status', (string) $filters['status']);
            })
            ->when(filter_var($filters['has_violations'] ?? false, FILTER_VALIDATE_BOOLEAN), function ($query): void {
                $query->where('violation_count', '>', 0);
            })
            ->when($search !== '', function ($query) use ($search): void {
                $query->whereHas('user', function ($userQuery) use ($search): void {
                    $userQuery->whereLike('name', "%{$search}%")
                        ->orWhereLike('email', "%{$search}%")
                        ->orWhereLike('student_code', "%{$search}%");
                });
            })
            ->latest('id')
            ->paginate($perPage);
    }

    /**
     * @return array<string, mixed>
     */
    public function getResultDetail(ExamResult $examResult): array
    {
        $examResult->load([
            'user:id,name,email,student_code',
            'exam:id,code,title,pass_score,total_questions',
            'session:id,title,room,duration',
            'resultQuestions.question.answers',
            'studentAnswers',
            'violations',
        ]);

        $studentAnswersByQuestion = $examResult->studentAnswers->keyBy('question_id');

        $correctCount = 0;
        $wrongCount = 0;
        $skippedCount = 0;

        $questionsReview = $examResult->resultQuestions->map(function ($resultQuestion) use (
            $studentAnswersByQuestion,
            &$correctCount,
            &$wrongCount,
            &$skippedCount
        ): array {
            $question = $resultQuestion->question;
            $studentAnswer = $studentAnswersByQuestion->get($resultQuestion->question_id);

            if (! $studentAnswer || $studentAnswer->answer_id === null) {
                $skippedCount++;
                $answerState = 'skipped';
            } elseif ((bool) $studentAnswer->is_correct) {
                $correctCount++;
                $answerState = 'correct';
            } else {
                $wrongCount++;
                $answerState = 'wrong';
            }

            return [
                'order' => $resultQuestion->order,
                'score' => (float) $resultQuestion->score,
                'question_id' => $resultQuestion->question_id,
                'content' => $question?->content,
                'difficulty' => $question?->difficulty,
                'image' => $question?->image,
                'explanation' => $question?->explanation,
                'selected_answer_id' => $studentAnswer?->answer_id,
                'is_correct' => $studentAnswer?->is_correct,
                'score_earned' => $studentAnswer?->score_earned !== null ? (float) $studentAnswer->score_earned : 0.0,
                'state' => $answerState,
                'answers' => $question ? $question->answers->map(fn ($answer): array => [
                    'id' => $answer->id,
                    'content' => $answer->content,
                    'is_correct' => (bool) $answer->is_correct,
                    'order' => $answer->order,
                ])->values()->all() : [],
            ];
        })->values()->all();

        $passScore = $examResult->exam ? (float) $examResult->exam->pass_score : 5.0;

        return [
            'result' => $examResult,
            'summary' => [
                'total_questions' => count($questionsReview),
                'correct_count' => $correctCount,
                'wrong_count' => $wrongCount,
                'skipped_count' => $skippedCount,
                'passed' => $examResult->score !== null && (float) $examResult->score >= $passScore,
            ],
            'questions' => $questionsReview,
        ];
    }
}
