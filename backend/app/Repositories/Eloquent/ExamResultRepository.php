<?php

namespace App\Repositories\Eloquent;

use App\Models\Exam;
use App\Models\ExamResult;
use App\Models\ExamSession;
use App\Models\User;
use App\Repositories\Contracts\ExamResultRepositoryInterface;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;

class ExamResultRepository extends BaseRepository implements ExamResultRepositoryInterface
{
    /**
     * Create a new exam result repository instance.
     */
    public function __construct(ExamResult $model)
    {
        parent::__construct($model);
    }

    /**
     * Find an in-progress attempt for the given student inside a specific exam session.
     */
    public function findInProgressForStudentInSession(int $examSessionId, int $studentId): ?ExamResult
    {
        /** @var ExamResult|null $result */
        $result = $this->model->newQuery()
            ->with(['examSession.exam:id,duration'])
            ->where('exam_session_id', $examSessionId)
            ->where('user_id', $studentId)
            ->where('status', 'in_progress')
            ->orderByDesc('attempt_number')
            ->orderByDesc('id')
            ->first();

        return $result;
    }

    /**
     * Find the latest active in-progress attempt for the given student across sessions.
     */
    public function findLatestInProgressForStudent(int $studentId): ?ExamResult
    {
        /** @var ExamResult|null $result */
        $result = $this->model->newQuery()
            ->with([
                'examSession' => function (BelongsTo $sessionQuery): void {
                    $sessionQuery->with(['exam.subject:id,code,name']);
                },
                'resultQuestions' => function (HasMany $rqQuery): void {
                    $rqQuery->orderBy('order')
                        ->with([
                            'question' => function (BelongsTo $qQuery): void {
                                $qQuery->with([
                                    'answers' => function (HasMany $aQuery): void {
                                        $aQuery->orderBy('order')->orderBy('id');
                                    },
                                ]);
                            },
                        ]);
                },
                'studentAnswers',
            ])
            ->where('user_id', $studentId)
            ->where('status', 'in_progress')
            ->orderByDesc('started_at')
            ->orderByDesc('id')
            ->first();

        return $result;
    }

    /**
     * Load an attempt with exam session, assigned questions, answer options, and student answers.
     */
    public function findWithQuestionsAndAnswers(int $attemptId): ?ExamResult
    {
        /** @var ExamResult|null $result */
        $result = $this->model->newQuery()
            ->with([
                'examSession' => function (BelongsTo $sessionQuery): void {
                    $sessionQuery->with(['exam.subject:id,code,name']);
                },
                'resultQuestions' => function (HasMany $rqQuery): void {
                    $rqQuery->orderBy('order')
                        ->with([
                            'question' => function (BelongsTo $qQuery): void {
                                $qQuery->with([
                                    'answers' => function (HasMany $aQuery): void {
                                        $aQuery->orderBy('order')->orderBy('id');
                                    },
                                ]);
                            },
                        ]);
                },
                'studentAnswers',
            ])
            ->whereKey($attemptId)
            ->first();

        return $result;
    }

    /**
     * Load only attempt metadata and session duration in a single joined SQL query.
     */
    public function findLightAttempt(int $attemptId): ?ExamResult
    {
        $row = DB::table('exam_results')
            ->join('exam_sessions', 'exam_sessions.id', '=', 'exam_results.exam_session_id')
            ->join('exams', 'exams.id', '=', 'exam_results.exam_id')
            ->where('exam_results.id', $attemptId)
            ->first([
                'exam_results.id',
                'exam_results.exam_session_id',
                'exam_results.exam_id',
                'exam_results.user_id',
                'exam_results.attempt_number',
                'exam_results.score',
                'exam_results.status',
                'exam_results.started_at',
                'exam_results.submitted_at',
                'exam_sessions.duration as session_duration',
                'exam_sessions.is_unlimited_time as session_is_unlimited_time',
                'exam_sessions.end_time as session_end_time',
                'exams.duration as exam_duration',
            ]);

        return $row !== null ? $this->hydrateLightAttempt($row) : null;
    }

    /**
     * Load the latest active in-progress attempt metadata in a single joined SQL query.
     */
    public function findLatestLightInProgressForStudent(int $studentId): ?ExamResult
    {
        $row = DB::table('exam_results')
            ->join('exam_sessions', 'exam_sessions.id', '=', 'exam_results.exam_session_id')
            ->join('exams', 'exams.id', '=', 'exam_results.exam_id')
            ->where('exam_results.user_id', $studentId)
            ->where('exam_results.status', 'in_progress')
            ->orderByDesc('exam_results.started_at')
            ->orderByDesc('exam_results.id')
            ->first([
                'exam_results.id',
                'exam_results.exam_session_id',
                'exam_results.exam_id',
                'exam_results.user_id',
                'exam_results.attempt_number',
                'exam_results.score',
                'exam_results.status',
                'exam_results.started_at',
                'exam_results.submitted_at',
                'exam_sessions.duration as session_duration',
                'exam_sessions.is_unlimited_time as session_is_unlimited_time',
                'exam_sessions.end_time as session_end_time',
                'exams.duration as exam_duration',
            ]);

        return $row !== null ? $this->hydrateLightAttempt($row) : null;
    }

    /**
     * Count total attempts recorded for a student in the given exam session.
     */
    public function countForStudentInSession(int $examSessionId, int $studentId): int
    {
        return $this->model->newQuery()
            ->where('exam_session_id', $examSessionId)
            ->where('user_id', $studentId)
            ->count();
    }

    /**
     * Paginate completed exam attempts for the authenticated student with filters.
     *
     * @param  array{search?: string|null, mode?: string, score_range?: string, from_date?: string|null, per_page?: int}  $filters
     * @return LengthAwarePaginator<int, ExamResult>
     */
    public function paginateHistoryForStudent(User $student, array $filters): LengthAwarePaginator
    {
        $query = $this->model->newQuery()
            ->with([
                'examSession:id,exam_id,title,room,session_type,duration,is_unlimited_time,allow_review_questions',
                'exam' => function (BelongsTo $examQuery): void {
                    $examQuery->select([
                        'id',
                        'subject_id',
                        'code',
                        'title',
                        'duration',
                        'total_questions',
                        'pass_score',
                    ])->with('subject:id,code,name');
                },
            ])
            ->withCount([
                'resultQuestions as result_questions_count',
                'studentAnswers as correct_answers_count' => function (Builder $answerQuery): void {
                    $answerQuery->where('is_correct', true);
                },
            ])
            ->where('user_id', $student->id)
            ->whereIn('status', ['submitted', 'auto_submitted']);

        $search = isset($filters['search']) ? trim((string) $filters['search']) : '';
        if ($search !== '') {
            $query->where(function (Builder $searchQuery) use ($search): void {
                $searchQuery->whereHas('examSession', function (Builder $sessionQuery) use ($search): void {
                    $this->applyCaseInsensitiveLike($sessionQuery, 'title', $search, 'and');
                    $this->applyCaseInsensitiveLike($sessionQuery, 'room', $search, 'or');
                });

                $searchQuery->orWhereHas('exam', function (Builder $examQuery) use ($search): void {
                    $this->applyCaseInsensitiveLike($examQuery, 'title', $search, 'and');
                    $this->applyCaseInsensitiveLike($examQuery, 'code', $search, 'or');

                    $examQuery->orWhereHas('subject', function (Builder $subjectQuery) use ($search): void {
                        $this->applyCaseInsensitiveLike($subjectQuery, 'name', $search, 'and');
                        $this->applyCaseInsensitiveLike($subjectQuery, 'code', $search, 'or');
                    });
                });
            });
        }

        $mode = $filters['mode'] ?? 'all';
        if (in_array($mode, ['official', 'practice', 'survey'], true)) {
            $query->whereHas('examSession', function (Builder $sessionQuery) use ($mode): void {
                $sessionQuery->where('session_type', $mode);
            });
        }

        $scoreRange = $filters['score_range'] ?? 'all';
        match ($scoreRange) {
            'high' => $query->where('score', '>=', 9.0),
            'good' => $query->where('score', '>=', 8.0)->where('score', '<', 9.0),
            'medium' => $query->where('score', '>=', 5.0)->where('score', '<', 8.0),
            'fail' => $query->where('score', '<', 5.0),
            default => null,
        };

        $fromDate = $filters['from_date'] ?? null;
        if (is_string($fromDate) && $fromDate !== '') {
            $startOfDay = CarbonImmutable::parse($fromDate)->startOfDay();
            $query->where('submitted_at', '>=', $startOfDay);
        }

        $perPage = $filters['per_page'] ?? 10;

        return $query
            ->orderByDesc('submitted_at')
            ->orderByDesc('id')
            ->paginate($perPage);
    }

    /**
     * Retrieve the highest attempt_number recorded for a student in the given exam session.
     */
    public function maxAttemptNumberForStudent(int $examSessionId, int $studentId): int
    {
        return (int) ($this->model->newQuery()
            ->where('exam_session_id', $examSessionId)
            ->where('user_id', $studentId)
            ->max('attempt_number') ?? 0);
    }

    /**
     * Hydrate an ExamResult model with examSession and exam relations from a joined stdClass row.
     */
    private function hydrateLightAttempt(object $row): ExamResult
    {
        $exam = (new Exam)->forceFill([
            'id' => $row->exam_id,
            'duration' => $row->exam_duration,
        ]);
        $exam->exists = true;

        $session = (new ExamSession)->forceFill([
            'id' => $row->exam_session_id,
            'exam_id' => $row->exam_id,
            'duration' => $row->session_duration,
            'is_unlimited_time' => (bool) $row->session_is_unlimited_time,
            'end_time' => $row->session_end_time,
        ]);
        $session->exists = true;
        $session->setRelation('exam', $exam);

        $attempt = (new ExamResult)->forceFill([
            'id' => $row->id,
            'exam_session_id' => $row->exam_session_id,
            'exam_id' => $row->exam_id,
            'user_id' => $row->user_id,
            'attempt_number' => $row->attempt_number,
            'score' => $row->score,
            'status' => $row->status,
            'started_at' => $row->started_at,
            'submitted_at' => $row->submitted_at,
        ]);
        $attempt->exists = true;
        $attempt->setRelation('examSession', $session);

        return $attempt;
    }

    /**
     * Determine whether the student has been disqualified in the given exam session.
     */
    public function hasDisqualifiedForStudentInSession(int $examSessionId, int $studentId): bool
    {
        return $this->model->newQuery()
            ->where('exam_session_id', $examSessionId)
            ->where('user_id', $studentId)
            ->where('status', 'disqualified')
            ->exists();
    }
}
