<?php

namespace App\Repositories\Eloquent;

use App\Models\Subject;
use App\Repositories\Contracts\SubjectRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

class SubjectRepository extends BaseRepository implements SubjectRepositoryInterface
{
    public function __construct(Subject $model)
    {
        parent::__construct($model);
    }

    /**
     * @param  array{search?: ?string, sort?: ?string}  $filters
     */
    public function paginateWithFilters(array $filters, int $perPage = 10): LengthAwarePaginator
    {
        $query = $this->model->newQuery()->with('createdBy:id,name,email');
        $search = mb_strtolower(trim((string) ($filters['search'] ?? '')), 'UTF-8');

        if ($search !== '') {
            $pattern = '%'.$search.'%';
            $query->where(function (Builder $builder) use ($pattern): void {
                $builder->whereRaw('LOWER(name) LIKE ?', [$pattern])
                    ->orWhereRaw('LOWER(code) LIKE ?', [$pattern])
                    ->orWhereHas('createdBy', function (Builder $ownerQuery) use ($pattern): void {
                        $ownerQuery->whereRaw('LOWER(name) LIKE ?', [$pattern])
                            ->orWhereRaw('LOWER(email) LIKE ?', [$pattern]);
                    });
            });
        }

        match ((string) ($filters['sort'] ?? 'latest')) {
            'name-asc' => $query->orderBy('name')->orderBy('id'),
            'code-asc' => $query->orderBy('code')->orderBy('id'),
            default => $query->orderByDesc('created_at')->orderByDesc('id'),
        };

        return $query->paginate(max(1, min($perPage, 100)));
    }

    public function findWithOwner(int|string $id): Subject
    {
        return $this->model->newQuery()
            ->with('createdBy:id,name,email')
            ->findOrFail($id);
    }

    /**
     * @return array{total: int, owners: int}
     */
    public function getKpiStats(): array
    {
        $row = $this->model->newQuery()
            ->selectRaw('COUNT(*) as total')
            ->selectRaw('COUNT(DISTINCT created_by) as owners')
            ->first();

        return [
            'total' => (int) ($row?->total ?? 0),
            'owners' => (int) ($row?->owners ?? 0),
        ];
    }

    /**
     * @param  array<int, int|string>  $ids
     */
    public function bulkDelete(array $ids): int
    {
        return $this->model->newQuery()
            ->whereIn('id', $ids)
            ->delete();
    }
}
