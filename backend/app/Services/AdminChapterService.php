<?php

namespace App\Services;

use App\Models\Chapter;
use App\Repositories\Contracts\ChapterRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;

class AdminChapterService extends BaseService
{
    public function __construct(
        private readonly ChapterRepositoryInterface $chapterRepository
    ) {}

    /**
     * @return Collection<int, Chapter>
     */
    public function listForSubject(int $subjectId): Collection
    {
        return $this->chapterRepository->listForSubject($subjectId);
    }

    public function findForSubject(int $subjectId, int|string $chapterId): Chapter
    {
        return $this->chapterRepository->findForSubject($subjectId, $chapterId);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function createForSubject(int $subjectId, array $data): Chapter
    {
        /** @var Chapter */
        return $this->chapterRepository->createForSubject($subjectId, $data);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function updateForSubject(int $subjectId, int|string $chapterId, array $data): Chapter
    {
        return $this->chapterRepository->updateForSubject($subjectId, $chapterId, $data);
    }

    public function deleteForSubject(int $subjectId, int|string $chapterId): bool
    {
        return $this->chapterRepository->deleteForSubject($subjectId, $chapterId);
    }
}
