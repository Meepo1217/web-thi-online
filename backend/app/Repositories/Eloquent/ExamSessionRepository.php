<?php

namespace App\Repositories\Eloquent;

use App\Models\ExamSession;
use App\Models\User;
use App\Repositories\Contracts\ExamSessionRepositoryInterface;
use Carbon\CarbonInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ExamSessionRepository extends BaseRepository implements ExamSessionRepositoryInterface
{
    /**
     * Visible published status values across DB specification and Enum conventions.
     *
     * @var array<int, string>
     */
    private const array PUBLISHED_STATUSES = ['published', 'active', 'ongoing', 'scheduled'];

    /**
     * Completed student result status values.
     *
     * @var array<int, string>
     */
    private const array COMPLETED_RESULT_STATUSES = ['submitted', 'auto_submitted'];

    /**
     * Create a new exam session repository instance.
     */
    public function __construct(ExamSession $model)
    {
        parent::__construct($model);
    }

    /**
     * Paginate public exam sessions visible to the given student with search and filter criteria.
     *
     * @param  array{search?: string|null, filter?: string, availability?: string, per_page?: int}  $filters
     * @return LengthAwarePaginator<int, ExamSession>
     */
    public function paginateVisibleForStudent(
        User $student,
        array $filters,
        ?CarbonInterface $now = null,
    ): LengthAwarePaginator {
        $referenceTime = $now ?? now();
        $search = isset($filters['search']) ? trim((string) $filters['search']) : '';
        $query = $this->baseVisibleQuery($student, $referenceTime, false, $search);

        if ($search !== '') {
            $query->where(function (Builder $searchQuery) use ($search): void {
                $this->applyCaseInsensitiveLike($searchQuery, 'title', $search, 'and');
                $this->applyCaseInsensitiveLike($searchQuery, 'room', $search, 'or');
                $this->applyCaseInsensitiveLike($searchQuery, 'department', $search, 'or');

                $searchQuery->orWhereHas('creator', function (Builder $creatorQuery) use ($search): void {
                    $this->applyCaseInsensitiveLike($creatorQuery, 'name', $search, 'and');
                });

                $searchQuery->orWhereHas('exam', function (Builder $examQuery) use ($search): void {
                    $this->applyCaseInsensitiveLike($examQuery, 'title', $search, 'and');
                    $this->applyCaseInsensitiveLike($examQuery, 'code', $search, 'or');

                    $examQuery->orWhereHas('subject', function (Builder $subjectQuery) use ($search): void {
                        $this->applyCaseInsensitiveLike($subjectQuery, 'name', $search, 'and');
                        $this->applyCaseInsensitiveLike($subjectQuery, 'code', $search, 'or');
                    });

                    $examQuery->orWhereHas('creator', function (Builder $examCreatorQuery) use ($search): void {
                        $this->applyCaseInsensitiveLike($examCreatorQuery, 'name', $search, 'and');
                    });
                });
            });
        }

        $filter = $filters['filter'] ?? 'all';
        match ($filter) {
            'ongoing' => $this->applyOpenConstraint($query, $referenceTime),
            'upcoming' => $this->applyUpcomingConstraint($query, $referenceTime),
            'trial' => $query->where('session_type', 'practice'),
            'completed' => $query->whereHas('results', function (Builder $resultQuery) use ($student): void {
                $resultQuery->where('user_id', $student->id)
                    ->whereIn('status', self::COMPLETED_RESULT_STATUSES);
            }),
            default => null,
        };

        $availability = $filters['availability'] ?? 'all';
        match ($availability) {
            'open' => $this->applyOpenConstraint($query, $referenceTime),
            'upcoming' => $this->applyUpcomingConstraint($query, $referenceTime),
            default => null,
        };

        $nowSql = $referenceTime->format('Y-m-d H:i:s');
        $perPage = $filters['per_page'] ?? 6;

        return $query
            ->orderByRaw(
                "CASE WHEN status IN ('published', 'active', 'ongoing', 'scheduled') AND (start_time IS NULL OR start_time <= ?) AND (end_time IS NULL OR end_time >= ?) THEN 0 WHEN status IN ('published', 'active', 'ongoing', 'scheduled') AND start_time > ? THEN 1 ELSE 2 END",
                [$nowSql, $nowSql, $nowSql],
            )
            ->orderBy('start_time')
            ->orderByDesc('id')
            ->paginate($perPage);
    }

    /**
     * Find a single exam session visible to the given student with attempt and answer statistics.
     */
    public function findVisibleForStudent(
        int $examSessionId,
        User $student,
        ?CarbonInterface $now = null,
    ): ?ExamSession {
        $referenceTime = $now ?? now();

        /** @var ExamSession|null $session */
        $session = $this->baseVisibleQuery($student, $referenceTime, true)
            ->whereKey($examSessionId)
            ->first();

        return $session;
    }

    /**
     * Find a public, non-draft exam session with exam template, active questions, answers, and criteria.
     */
    public function findPublicForAttemptStart(int $examSessionId): ?ExamSession
    {
        /** @var ExamSession|null $session */
        $session = $this->model->newQuery()
            ->with([
                'exam' => function (BelongsTo $examQuery): void {
                    $examQuery->with([
                        'subject:id,code,name,description',
                        'questions' => function ($questionQuery): void {
                            $questionQuery->where('questions.status', 'active')
                                ->with('answers:id,question_id,content,order');
                        },
                        'criteria',
                    ]);
                },
            ])
            ->whereIn('visibility', ['public', 'pin'])
            ->where('status', '!=', 'draft')
            ->whereKey($examSessionId)
            ->first();

        return $session;
    }

    /**
     * Build the base Eloquent query for exam sessions visible to the given student.
     *
     * @return Builder<ExamSession>
     */
    private function baseVisibleQuery(
        User $student,
        CarbonInterface $now,
        bool $includeAnswerStats,
        string $search = '',
    ): Builder {
        return $this->model->newQuery()
            ->with([
                'creator:id,name',
                'exam' => function (BelongsTo $examQuery): void {
                    $examQuery->select([
                        'id',
                        'subject_id',
                        'code',
                        'title',
                        'description',
                        'duration',
                        'total_questions',
                        'pass_score',
                        'created_by',
                    ])
                        ->withCount('questions')
                        ->with([
                            'subject:id,code,name,description',
                            'creator:id,name',
                        ]);
                },
                'results' => function (HasMany $resultQuery) use ($student, $includeAnswerStats): void {
                    $resultQuery->where('user_id', $student->id)
                        ->orderByDesc('attempt_number')
                        ->orderByDesc('id');

                    if ($includeAnswerStats) {
                        $resultQuery->with('studentAnswers:id,exam_result_id,question_id,answer_id,is_correct,score_earned');
                    }
                },
            ])
            ->where(function (Builder $visibilityModeQuery) use ($search, $student): void {
                $visibilityModeQuery->where('visibility', 'public');

                // Kỳ thi chính thức (visibility = 'pin'): chỉ hiện khi thí sinh tìm đúng mã phòng thi (hoặc đã từng tham gia)
                if ($search !== '') {
                    $normalizedSearch = mb_strtolower($search, 'UTF-8');
                    $visibilityModeQuery->orWhere(function (Builder $roomLookupQuery) use ($normalizedSearch): void {
                        $roomLookupQuery->where('visibility', 'pin')
                            ->whereRaw('LOWER(TRIM(room)) = ?', [$normalizedSearch]);
                    });
                }

                $visibilityModeQuery->orWhere(function (Builder $participatedPinQuery) use ($student): void {
                    $participatedPinQuery->where('visibility', 'pin')
                        ->whereHas('results', function (Builder $resultQuery) use ($student): void {
                            $resultQuery->where('user_id', $student->id);
                        });
                });
            })
            ->where(function (Builder $visibilityQuery) use ($student, $now): void {
                $visibilityQuery
                    ->where(function (Builder $activePublished) use ($now): void {
                        $activePublished->whereIn('status', self::PUBLISHED_STATUSES)
                            ->where(function (Builder $endQuery) use ($now): void {
                                $endQuery->whereNull('end_time')
                                    ->orWhere('end_time', '>=', $now);
                            });
                    })
                    ->orWhere(function (Builder $takenSession) use ($student): void {
                        $takenSession->whereIn('status', ['published', 'active', 'ongoing', 'scheduled', 'closed', 'ended'])
                            ->whereHas('results', function (Builder $resultQuery) use ($student): void {
                                $resultQuery->where('user_id', $student->id);
                            });
                    });
            });
    }

    /**
     * Constrain the query to currently open published exam sessions.
     *
     * @param  Builder<ExamSession>  $query
     */
    private function applyOpenConstraint(Builder $query, CarbonInterface $now): void
    {
        $query->whereIn('status', self::PUBLISHED_STATUSES)
            ->where(function (Builder $startQuery) use ($now): void {
                $startQuery->whereNull('start_time')
                    ->orWhere('start_time', '<=', $now);
            })
            ->where(function (Builder $endQuery) use ($now): void {
                $endQuery->whereNull('end_time')
                    ->orWhere('end_time', '>=', $now);
            });
    }

    /**
     * Constrain the query to upcoming published exam sessions.
     *
     * @param  Builder<ExamSession>  $query
     */
    private function applyUpcomingConstraint(Builder $query, CarbonInterface $now): void
    {
        $query->whereIn('status', self::PUBLISHED_STATUSES)
            ->whereNotNull('start_time')
            ->where('start_time', '>', $now)
            ->where(function (Builder $endQuery) use ($now): void {
                $endQuery->whereNull('end_time')
                    ->orWhere('end_time', '>=', $now);
            });
    }
}
