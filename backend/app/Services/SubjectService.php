<?php

namespace App\Services;

use App\Models\Subject;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SubjectService extends BaseService
{
    /**
     * @param  array<string, mixed>  $filters
     */
    public function paginate(User $actor, array $filters = []): LengthAwarePaginator
    {
        $perPage = min(max((int) ($filters['per_page'] ?? 15), 1), 100);
        $search = trim((string) ($filters['search'] ?? ''));

        return Subject::query()
            ->withCount([
                'chapters',
                'questions' => function ($query) use ($actor): void {
                    $query->visibleTo($actor);
                },
                'exams' => function ($query) use ($actor): void {
                    $query->visibleTo($actor);
                },
            ])
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($subQuery) use ($search): void {
                    $subQuery->whereLike('name', "%{$search}%")
                        ->orWhereLike('code', "%{$search}%");
                });
            })
            ->latest('id')
            ->paginate($perPage);
    }

    public function getDetail(User $actor, Subject $subject): Subject
    {
        return $subject
            ->loadCount([
                'chapters',
                'questions' => function ($query) use ($actor): void {
                    $query->visibleTo($actor);
                },
                'exams' => function ($query) use ($actor): void {
                    $query->visibleTo($actor);
                },
            ])
            ->load([
                'chapters' => function ($query) use ($actor): void {
                    $query->withCount([
                        'questions' => function ($questionQuery) use ($actor): void {
                            $questionQuery->visibleTo($actor);
                        },
                        'exams' => function ($examQuery) use ($actor): void {
                            $examQuery->visibleTo($actor);
                        },
                        'examCriteria' => function ($criteriaQuery) use ($actor): void {
                            $criteriaQuery->whereHas('exam', function ($examQuery) use ($actor): void {
                                $examQuery->visibleTo($actor);
                            });
                        },
                    ])
                        ->orderBy('order')
                        ->orderBy('id');
                },
            ]);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data): Subject
    {
        return DB::transaction(function () use ($data): Subject {
            $subject = Subject::create([
                'code' => strtoupper(trim($data['code'])),
                'name' => trim($data['name']),
                'description' => $data['description'] ?? null,
            ]);

            return $subject->loadCount(['chapters', 'questions', 'exams']);
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(Subject $subject, array $data): Subject
    {
        return DB::transaction(function () use ($subject, $data): Subject {
            if (isset($data['code'])) {
                $data['code'] = strtoupper(trim($data['code']));
            }
            if (isset($data['name'])) {
                $data['name'] = trim($data['name']);
            }
            $subject->update($data);

            return $subject->fresh()->loadCount(['chapters', 'questions', 'exams']);
        });
    }

    public function delete(Subject $subject): void
    {
        if ($subject->questions()->exists() || $subject->exams()->exists()) {
            throw ValidationException::withMessages([
                'subject' => ['Không thể xóa môn học vì đang có câu hỏi hoặc đề thi trực thuộc.'],
            ]);
        }
        DB::transaction(function () use ($subject): void {
            $subject->delete();
        });
    }
}
