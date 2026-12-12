<?php

namespace App\Repositories\Contracts;

use App\Models\Question;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface QuestionRepositoryInterface extends BaseRepositoryInterface
{
    /**
     * @param  array{search?: ?string, format?: ?string}  $filters
     */
    public function paginateForChapter(int $chapterId, array $filters, int $perPage = 10): LengthAwarePaginator;

    public function findForChapter(int $chapterId, int|string $questionId): Question;

    /**
     * @param  array<string, mixed>  $data
     */
    public function createForChapter(int $chapterId, array $data): Question;

    /**
     * @param  array<string, mixed>  $data
     */
    public function updateForChapter(int $chapterId, int|string $questionId, array $data): Question;

    public function deleteForChapter(int $chapterId, int|string $questionId): bool;
}
