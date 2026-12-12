<?php

namespace App\Services;

use App\Models\Chapter;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ChapterService extends BaseService
{
    /**
     * @return Collection<int, Chapter>
     */
    public function listBySubject(User $actor, Subject $subject): Collection
    {
        return $subject->chapters()
            ->withCount([
                'questions' => function ($query) use ($actor): void {
                    $query->visibleTo($actor);
                },
                'exams' => function ($query) use ($actor): void {
                    $query->visibleTo($actor);
                },
                'examCriteria' => function ($query) use ($actor): void {
                    $query->whereHas('exam', function ($examQuery) use ($actor): void {
                        $examQuery->visibleTo($actor);
                    });
                },
            ])
            ->orderBy('order')
            ->orderBy('id')
            ->get();
    }

    public function getDetail(User $actor, Chapter $chapter): Chapter
    {
        return $chapter->loadCount([
            'questions' => function ($query) use ($actor): void {
                $query->visibleTo($actor);
            },
            'exams' => function ($query) use ($actor): void {
                $query->visibleTo($actor);
            },
            'examCriteria' => function ($query) use ($actor): void {
                $query->whereHas('exam', function ($examQuery) use ($actor): void {
                    $examQuery->visibleTo($actor);
                });
            },
        ]);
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

            return $chapter->loadCount(['questions', 'exams', 'examCriteria']);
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

            return $chapter->fresh()->loadCount(['questions', 'exams', 'examCriteria']);
        });
    }

    public function delete(Chapter $chapter): void
    {
        if ($chapter->questions()->exists() || $chapter->exams()->exists() || $chapter->examCriteria()->exists()) {
            throw ValidationException::withMessages([
                'chapter' => ['Không thể xóa chương vì đang có câu hỏi hoặc đề thi trực thuộc.'],
            ]);
        }
        DB::transaction(function () use ($chapter): void {
            $chapter->delete();
        });
    }
}
