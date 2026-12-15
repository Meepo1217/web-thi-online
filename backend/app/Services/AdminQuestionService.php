<?php

namespace App\Services;

use App\Models\Question;
use App\Repositories\Contracts\QuestionRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class AdminQuestionService extends BaseService
{
    public function __construct(
        private readonly QuestionRepositoryInterface $questionRepository
    ) {}

    /**
     * @param  array{search?: ?string, format?: ?string}  $filters
     */
    public function paginateForChapter(int $chapterId, array $filters, int $perPage = 10): LengthAwarePaginator
    {
        return $this->questionRepository->paginateForChapter($chapterId, $filters, $perPage);
    }

    public function findForChapter(int $chapterId, int|string $questionId): Question
    {
        return $this->questionRepository->findForChapter($chapterId, $questionId);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function createForChapter(int $chapterId, array $data): Question
    {
        /** @var Question */
        return $this->questionRepository->createForChapter($chapterId, $data);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function updateForChapter(int $chapterId, int|string $questionId, array $data): Question
    {
        return $this->questionRepository->updateForChapter($chapterId, $questionId, $data);
    }

    public function deleteForChapter(int $chapterId, int|string $questionId): bool
    {
        return $this->questionRepository->deleteForChapter($chapterId, $questionId);
    }
}
