<?php

namespace App\Repositories\Contracts;

use App\Models\Chapter;
use Illuminate\Database\Eloquent\Collection;

interface ChapterRepositoryInterface extends BaseRepositoryInterface
{
    /**
     * @return Collection<int, Chapter>
     */
    public function listForSubject(int $subjectId): Collection;

    public function findForSubject(int $subjectId, int|string $chapterId): Chapter;

    /**
     * @param  array<string, mixed>  $data
     */
    public function createForSubject(int $subjectId, array $data): Chapter;

    /**
     * @param  array<string, mixed>  $data
     */
    public function updateForSubject(int $subjectId, int|string $chapterId, array $data): Chapter;

    public function deleteForSubject(int $subjectId, int|string $chapterId): bool;
}
