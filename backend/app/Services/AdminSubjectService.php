<?php

namespace App\Services;

use App\Models\Subject;
use App\Repositories\Contracts\SubjectRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class AdminSubjectService extends BaseService
{
    public function __construct(
        private readonly SubjectRepositoryInterface $subjectRepository
    ) {}

    /**
     * Get paginated subjects and KPI statistics.
     *
     * @param  array<string, mixed>  $filters
     * @return array{paginator: LengthAwarePaginator, kpi: array{total: int, owners: int}}
     */
    public function listSubjects(array $filters): array
    {
        $perPage = (int) ($filters['per_page'] ?? 10);

        return [
            'paginator' => $this->subjectRepository->paginateWithFilters($filters, $perPage),
            'kpi' => $this->subjectRepository->getKpiStats(),
        ];
    }

    /**
     * Find a subject by ID.
     */
    public function getSubjectById(int|string $id): Subject
    {
        return $this->subjectRepository->findWithOwner($id);
    }

    /**
     * Create a subject.
     *
     * @param  array<string, mixed>  $data
     */
    public function createSubject(array $data): Subject
    {
        /** @var Subject */
        $subject = $this->subjectRepository->create($data);

        return $subject->load('createdBy:id,name,email');
    }

    /**
     * Update a subject.
     *
     * @param  array<string, mixed>  $data
     */
    public function updateSubject(int|string $id, array $data): Subject
    {
        /** @var Subject */
        $subject = $this->subjectRepository->update($id, $data);

        return $subject->load('createdBy:id,name,email');
    }

    /**
     * Delete a subject.
     */
    public function deleteSubject(int|string $id): bool
    {
        return (bool) $this->subjectRepository->delete($id);
    }

    /**
     * Delete multiple subjects.
     *
     * @param  array<int, int|string>  $ids
     */
    public function bulkDelete(array $ids): int
    {
        return $this->subjectRepository->bulkDelete($ids);
    }
}
