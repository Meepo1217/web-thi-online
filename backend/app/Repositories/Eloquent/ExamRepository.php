<?php

namespace App\Repositories\Eloquent;

use App\Models\Exam;
use App\Models\Subject;
use App\Repositories\Contracts\ExamRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

class ExamRepository extends BaseRepository implements ExamRepositoryInterface
{
    public function __construct(Exam $model)
    {
        parent::__construct($model);
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    public function paginateWithFilters(array $filters, int $perPage = 10): LengthAwarePaginator
    {
        $query = $this->model->newQuery()
            ->with(['subject:id,name,code', 'createdBy:id,name,email']);
        $search = mb_strtolower(trim((string) ($filters['search'] ?? '')), 'UTF-8');

        if ($search !== '') {
            $pattern = '%'.$search.'%';
            $query->where(function (Builder $builder) use ($pattern): void {
                $builder->whereRaw('LOWER(name) LIKE ?', [$pattern])
                    ->orWhereRaw('LOWER(code) LIKE ?', [$pattern])
                    ->orWhereRaw('LOWER(subject_name) LIKE ?', [$pattern])
                    ->orWhereHas('subject', function (Builder $subjectQuery) use ($pattern): void {
                        $subjectQuery->whereRaw('LOWER(name) LIKE ?', [$pattern])
                            ->orWhereRaw('LOWER(code) LIKE ?', [$pattern]);
                    });
            });
        }

        if (! empty($filters['subject_id'])) {
            $query->where('subject_id', $filters['subject_id']);
        } elseif (! empty($filters['subject'])) {
            $subject = mb_strtolower(trim((string) $filters['subject']), 'UTF-8');
            $query->where(function (Builder $builder) use ($subject): void {
                $builder->whereRaw('LOWER(subject_name) = ?', [$subject])
                    ->orWhereHas('subject', fn (Builder $subjectQuery) => $subjectQuery
                        ->whereRaw('LOWER(name) = ?', [$subject]));
            });
        }

        if (! empty($filters['status']) && $filters['status'] !== 'all') {
            $query->where('status', $filters['status']);
        }

        match ((string) ($filters['sort'] ?? 'latest')) {
            'name-asc' => $query->orderBy('name')->orderBy('id'),
            'code-asc' => $query->orderBy('code')->orderBy('id'),
            'oldest' => $query->orderBy('created_at')->orderBy('id'),
            default => $query->orderByDesc('created_at')->orderByDesc('id'),
        };

        return $query->paginate(max(1, min($perPage, 100)));
    }

    public function findWithRelations(int|string $id): Exam
    {
        return $this->model->newQuery()
            ->with(['subject:id,name,code', 'createdBy:id,name,email'])
            ->findOrFail($id);
    }

    public function findSubjectIdByName(string $name): ?int
    {
        $subjectId = Subject::query()
            ->whereRaw('LOWER(name) = ?', [mb_strtolower(trim($name), 'UTF-8')])
            ->value('id');

        return $subjectId === null ? null : (int) $subjectId;
    }

    /**
     * @return array{total: int, attempts: int, active: int, locked: int}
     */
    public function getKpiStats(): array
    {
        return [
            'total' => $this->model->newQuery()->count(),
            'attempts' => (int) $this->model->newQuery()->sum('attempts'),
            'active' => $this->model->newQuery()->where('status', 'active')->count(),
            'locked' => $this->model->newQuery()->where('status', 'locked')->count(),
        ];
    }

    /**
     * @param  array<int, int|string>  $ids
     */
    public function bulkUpdateStatus(array $ids, string $status): int
    {
        return $this->model->newQuery()
            ->whereIn('id', $ids)
            ->update(['status' => $status]);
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
