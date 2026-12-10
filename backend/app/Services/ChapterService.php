<?php

namespace App\Services;

use App\Models\Chapter;
use App\Models\Subject;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ChapterService extends BaseService
{
    /**
     * @return Collection<int, Chapter>
     */
    public function listBySubject(Subject $subject): Collection
    {
        return $subject->chapters()
            ->withCount(['questions', 'examCriteria'])
            ->orderBy('order')
            ->orderBy('id')
            ->get();
    }

    public function getDetail(Chapter $chapter): Chapter
    {
        return $chapter->loadCount(['questions', 'examCriteria']);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(Subject $subject, array $data): Chapter
    {
        return DB::transaction(function () use ($subject, $data): Chapter {
            $nextOrder = isset($data['order'])
                ? (int) $data['order']
                : ((int) ($subject->chapters()->max('order') ?? 0) + 1);
            $chapter = $subject->chapters()->create([
                'name' => trim($data['name']),
                'order' => $nextOrder,
            ]);

            return $chapter->loadCount(['questions', 'examCriteria']);
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(Chapter $chapter, array $data): Chapter
    {
        return DB::transaction(function () use ($chapter, $data): Chapter {
            if (isset($data['name'])) {
                $data['name'] = trim($data['name']);
            }
            $chapter->update($data);

            return $chapter->fresh()->loadCount(['questions', 'examCriteria']);
        });
    }

    public function delete(Chapter $chapter): void
    {
        if ($chapter->questions()->exists() || $chapter->examCriteria()->exists()) {
            throw ValidationException::withMessages([
                'chapter' => ['Không thể xóa chương vì đang có câu hỏi hoặc ma trận đề thi sử dụng.'],
            ]);
        }
        DB::transaction(function () use ($chapter): void {
            $chapter->delete();
        });
    }
}
