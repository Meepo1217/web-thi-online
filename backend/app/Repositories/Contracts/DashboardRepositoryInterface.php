<?php

namespace App\Repositories\Contracts;

use App\Models\Exam;
use Illuminate\Database\Eloquent\Collection;

interface DashboardRepositoryInterface
{
    /**
     * @return array{
     *     students: array{total: int, active: int},
     *     exams: array{total: int, active: int, attempts: int},
     *     subjects: array{total: int},
     *     notifications: array{total: int, unread: int}
     * }
     */
    public function getKpiStats(): array;

    /**
     * @return array<int, int>
     */
    public function getMonthlyVisitCounts(int $year): array;

    public function recordVisit(string $sessionId): void;

    /**
     * @return Collection<int, Exam>
     */
    public function getRecentExams(int $limit = 6): Collection;

    /**
     * @return Collection<int, Exam>
     */
    public function getTopExams(int $limit = 10): Collection;
}
