<?php

namespace App\Repositories\Contracts;

use App\Models\Exam;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface ExamRepositoryInterface extends BaseRepositoryInterface
{
    /**
     * @param  array<string, mixed>  $filters
     */
    public function paginateWithFilters(array $filters, int $perPage = 10): LengthAwarePaginator;

    public function findWithRelations(int|string $id): Exam;

    public function findSubjectIdByName(string $name): ?int;

    /**
     * @return array{total: int, attempts: int, active: int, locked: int}
     */
    public function getKpiStats(): array;

    /**
     * @param  array<int, int|string>  $ids
     */
    public function bulkUpdateStatus(array $ids, string $status): int;

    /**
     * @param  array<int, int|string>  $ids
     */
    public function bulkDelete(array $ids): int;
}
