<?php

namespace App\Repositories\Contracts;

use App\Models\Subject;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface SubjectRepositoryInterface extends BaseRepositoryInterface
{
    /**
     * Paginate subjects using management search and sort filters.
     *
     * @param  array{search?: ?string, sort?: ?string}  $filters
     */
    public function paginateWithFilters(array $filters, int $perPage = 10): LengthAwarePaginator;

    /**
     * Find a subject with its owner.
     */
    public function findWithOwner(int|string $id): Subject;

    /**
     * Get subject count, distinct faculty count, and total credits.
     *
     * @return array{total: int, owners: int}
     */
    public function getKpiStats(): array;

    /**
     * Delete multiple subjects.
     *
     * @param  array<int, int|string>  $ids
     */
    public function bulkDelete(array $ids): int;
}
