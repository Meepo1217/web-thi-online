<?php

namespace App\Repositories\Contracts;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface UserRepositoryInterface extends BaseRepositoryInterface
{
    /**
     * Paginate users with search, role, status, and sort filters.
     *
     * @param  array{search?: ?string, role?: ?string, status?: ?string, sort?: ?string}  $filters
     */
    public function paginateWithFilters(array $filters, int $perPage = 10): LengthAwarePaginator;

    /**
     * Get KPI counts for user statuses.
     *
     * @return array{total: int, active: int, banned: int, pending: int}
     */
    public function getKpiStats(): array;

    /**
     * Bulk update status for multiple users.
     *
     * @param  array<int, int|string>  $ids
     */
    public function bulkUpdateStatus(array $ids, string $status): int;

    /**
     * Bulk delete multiple users.
     *
     * @param  array<int, int|string>  $ids
     */
    public function bulkDelete(array $ids): int;
}
