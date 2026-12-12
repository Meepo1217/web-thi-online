<?php

namespace App\Services;

use App\Exceptions\ExamDomainException;
use App\Models\ExamResult;
use App\Models\User;
use App\Repositories\Contracts\ExamResultRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class ExamResultService extends BaseService
{
    /**
     * Create a new exam result service instance.
     */
    public function __construct(
        private readonly ExamResultRepositoryInterface $examResultRepository,
    ) {}

    /**
     * Retrieve paginated exam history results for the authenticated student.
     *
     * @param  array{search?: string|null, mode?: string, score_range?: string, from_date?: string|null, per_page?: int}  $filters
     * @return LengthAwarePaginator<int, ExamResult>
     */
    public function getByStudent(User $student, array $filters): LengthAwarePaginator
    {
        return $this->examResultRepository->paginateHistoryForStudent($student, $filters);
    }

    /**
     * Retrieve detailed grading and review questions for a completed attempt owned by the student.
     */
    public function getDetail(int $resultId, User $student): ExamResult
    {
        $result = $this->examResultRepository->findWithQuestionsAndAnswers($resultId);

        if ($result === null) {
            throw new ExamDomainException(
                'Không tìm thấy kết quả bài thi.',
                'NotFound',
                404,
            );
        }

        if ((int) $result->user_id !== (int) $student->id) {
            throw new ExamDomainException(
                'Bạn không có quyền xem kết quả bài thi của thí sinh khác.',
                'ForbiddenAttempt',
                403,
            );
        }

        if (! $result->isCompleted()) {
            throw new ExamDomainException(
                'Bài thi này chưa được nộp nên chưa có kết quả chi tiết.',
                'ResultNotReady',
                409,
            );
        }

        return $result;
    }
}

