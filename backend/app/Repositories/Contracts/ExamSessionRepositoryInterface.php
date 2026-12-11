<?php

namespace App\Repositories\Contracts;

use App\Models\ExamSession;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface ExamSessionRepositoryInterface extends BaseRepositoryInterface
{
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
    ): LengthAwarePaginator;

    /**
     * Find a single exam session visible to the given student with attempt and answer statistics.
     */
    public function findVisibleForStudent(
        int $examSessionId,
        User $student,
        ?CarbonInterface $now = null,
    ): ?ExamSession;

    /**
     * Find a public, non-draft exam session with exam template, active questions, answers, and criteria.
     */
    public function findPublicForAttemptStart(int $examSessionId): ?ExamSession;
}
