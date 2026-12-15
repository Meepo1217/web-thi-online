<?php

namespace App\Services;

use App\Models\Exam;
use App\Repositories\Contracts\ExamRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class AdminExamService extends BaseService
{
    public function __construct(
        private readonly ExamRepositoryInterface $examRepository
    ) {}

    /**
     * @param  array<string, mixed>  $filters
     * @return array{paginator: LengthAwarePaginator, kpi: array{total: int, attempts: int, active: int, locked: int}}
     */
    public function listExams(array $filters): array
    {
        return [
            'paginator' => $this->examRepository->paginateWithFilters(
                $filters,
                (int) ($filters['per_page'] ?? 10)
            ),
            'kpi' => $this->examRepository->getKpiStats(),
        ];
    }

    public function getExamById(int|string $id): Exam
    {
        return $this->examRepository->findWithRelations($id);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function createExam(array $data): Exam
    {
        $payload = $this->normalizePayload($data);
        $payload['created_by'] ??= auth()->id();
        $exam = $this->examRepository->create($payload);

        return $this->examRepository->findWithRelations($exam->id);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function updateExam(int|string $id, array $data): Exam
    {
        $exam = $this->examRepository->findWithRelations($id);
        $payload = $this->normalizePayload($data, $exam);
        $this->examRepository->update($id, $payload);

        return $this->examRepository->findWithRelations($id);
    }

    public function updateStatus(int|string $id, string $status): Exam
    {
        $this->examRepository->update($id, ['status' => $status]);

        return $this->examRepository->findWithRelations($id);
    }

    public function deleteExam(int|string $id): bool
    {
        return (bool) $this->examRepository->delete($id);
    }

    /**
     * @param  array<int, int|string>  $ids
     */
    public function bulkAction(array $ids, string $action): int
    {
        return match ($action) {
            'lock' => $this->examRepository->bulkUpdateStatus($ids, 'locked'),
            'unlock' => $this->examRepository->bulkUpdateStatus($ids, 'active'),
            'delete' => $this->examRepository->bulkDelete($ids),
        };
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function normalizePayload(array $data, ?Exam $exam = null): array
    {
        $payload = array_intersect_key($data, array_flip([
            'code',
            'name',
            'title',
            'subject_id',
            'subject_name',
            'created_by',
            'description',
            'duration_minutes',
            'duration',
            'question_count',
            'total_questions',
            'status',
            'privacy',
            'password_enabled',
            'password',
            'settings',
            'question_items',
            'starts_at',
            'ends_at',
        ]));

        if (isset($payload['name']) && ! isset($payload['title'])) {
            $payload['title'] = $payload['name'];
        } elseif ($exam === null && ! isset($payload['title'])) {
            $payload['title'] = $payload['code'] ?? 'Đề thi mới';
        }

        if (isset($payload['title']) && ! isset($payload['name'])) {
            $payload['name'] = $payload['title'];
        }

        if (isset($payload['duration_minutes']) && ! isset($payload['duration'])) {
            $payload['duration'] = (int) $payload['duration_minutes'];
        } elseif ($exam === null && ! isset($payload['duration'])) {
            $payload['duration'] = 45;
        }

        if (isset($payload['duration']) && ! isset($payload['duration_minutes'])) {
            $payload['duration_minutes'] = (int) $payload['duration'];
        }

        if (isset($payload['question_count']) && ! isset($payload['total_questions'])) {
            $payload['total_questions'] = (int) $payload['question_count'];
        } elseif ($exam === null && ! isset($payload['total_questions'])) {
            $payload['total_questions'] = 0;
        }

        if (isset($payload['total_questions']) && ! isset($payload['question_count'])) {
            $payload['question_count'] = (int) $payload['total_questions'];
        }

        if (array_key_exists('subject', $data)) {
            $payload['subject_name'] = $data['subject'];
        }

        if (! array_key_exists('subject_id', $payload) && isset($payload['subject_name'])) {
            $payload['subject_id'] = $this->examRepository->findSubjectIdByName($payload['subject_name']);
        }

        if (isset($payload['settings']) && $exam !== null) {
            $payload['settings'] = array_replace($exam->settings ?? [], $payload['settings']);
        }

        if (($payload['password_enabled'] ?? null) === false) {
            $payload['password'] = null;
        }

        return $payload;
    }
}
