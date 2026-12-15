<?php

namespace App\Repositories\Eloquent;

use App\Models\Chapter;
use App\Models\Subject;
use App\Repositories\Contracts\ChapterRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

class ChapterRepository extends BaseRepository implements ChapterRepositoryInterface
{
    public function __construct(Chapter $model)
    {
        parent::__construct($model);
    }

    /**
     * @return Collection<int, Chapter>
     */
    public function listForSubject(int $subjectId): Collection
    {
        Subject::query()->findOrFail($subjectId);

        return Chapter::query()
            ->where('subject_id', $subjectId)
            ->withCount('questions')
            ->orderBy('order')
            ->orderBy('id')
            ->get();
    }

    public function findForSubject(int $subjectId, int|string $chapterId): Chapter
    {
        return Chapter::query()
            ->where('subject_id', $subjectId)
            ->withCount('questions')
            ->findOrFail($chapterId);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function createForSubject(int $subjectId, array $data): Chapter
    {
        $subject = Subject::query()->findOrFail($subjectId);
        $data['name'] = $data['title'];
        $data['order'] = $data['position'] ?? ((int) $subject->chapters()->max('order')) + 1;
        unset($data['title'], $data['position']);

        return $subject->chapters()->create($data)->loadCount('questions');
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function updateForSubject(int $subjectId, int|string $chapterId, array $data): Chapter
    {
        $chapter = $this->findForSubject($subjectId, $chapterId);
        $data['name'] = $data['title'];
        $data['order'] = $data['position'] ?? $chapter->order;
        unset($data['title'], $data['position']);
        $chapter->update($data);

        return $chapter->loadCount('questions');
    }

    public function deleteForSubject(int $subjectId, int|string $chapterId): bool
    {
        return DB::transaction(function () use ($subjectId, $chapterId): bool {
            $chapter = $this->findForSubject($subjectId, $chapterId);
            $chapter->questions()->delete();

            return (bool) $chapter->delete();
        });
    }
}
