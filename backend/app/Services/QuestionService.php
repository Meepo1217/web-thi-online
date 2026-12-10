<?php

namespace App\Services;

use App\Models\Question;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class QuestionService extends BaseService
{
    /**
     * @param  array<string, mixed>  $filters
     */
    public function paginate(array $filters = []): LengthAwarePaginator
    {
        $perPage = min(max((int) ($filters['per_page'] ?? 15), 1), 100);
        $search = trim((string) ($filters['search'] ?? ''));

        return Question::query()
            ->with([
                'subject:id,code,name',
                'chapter:id,subject_id,name,order',
                'answers',
            ])
            ->withCount('examQuestions')
            ->when(isset($filters['subject_id']) && $filters['subject_id'] !== '', function ($query) use ($filters): void {
                $query->where('subject_id', (int) $filters['subject_id']);
            })
            ->when(isset($filters['chapter_id']) && $filters['chapter_id'] !== '', function ($query) use ($filters): void {
                $query->where('chapter_id', (int) $filters['chapter_id']);
            })
            ->when(isset($filters['difficulty']) && $filters['difficulty'] !== '', function ($query) use ($filters): void {
                $query->where('difficulty', (string) $filters['difficulty']);
            })
            ->when(isset($filters['status']) && $filters['status'] !== '', function ($query) use ($filters): void {
                $query->where('status', (string) $filters['status']);
            })
            ->when($search !== '', function ($query) use ($search): void {
                $query->whereLike('content', "%{$search}%");
            })
            ->latest('id')
            ->paginate($perPage);
    }

    public function getDetail(Question $question): Question
    {
        return $question
            ->load([
                'subject:id,code,name',
                'chapter:id,subject_id,name,order',
                'creator:id,name,email',
                'answers',
            ])
            ->loadCount([
                'examQuestions',
                'studentAnswers',
                'studentAnswers as correct_answers_count' => function ($query): void {
                    $query->where('is_correct', true);
                },
            ]);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(User $actor, array $data): Question
    {
        return DB::transaction(function () use ($actor, $data): Question {
            $question = Question::create([
                'subject_id' => $data['subject_id'],
                'chapter_id' => $data['chapter_id'] ?? null,
                'content' => trim($data['content']),
                'type' => 'single_choice',
                'difficulty' => $data['difficulty'],
                'image' => $data['image'] ?? null,
                'explanation' => $data['explanation'] ?? null,
                'created_by' => $actor->id,
                'status' => $data['status'] ?? 'active',
            ]);

            foreach ($data['answers'] as $index => $answerData) {
                $question->answers()->create([
                    'content' => trim($answerData['content']),
                    'is_correct' => (bool) $answerData['is_correct'],
                    'order' => (int) ($answerData['order'] ?? ($index + 1)),
                ]);
            }

            return $question->load(['subject:id,code,name', 'chapter:id,subject_id,name,order', 'answers']);
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(Question $question, array $data): Question
    {
        return DB::transaction(function () use ($question, $data): Question {
            $answers = $data['answers'] ?? null;
            unset($data['answers']);

            if (isset($data['content'])) {
                $data['content'] = trim($data['content']);
            }

            $data['type'] = 'single_choice';
            $question->update($data);

            if (is_array($answers)) {
                $existingAnswers = $question->answers()->orderBy('order')->orderBy('id')->get()->values();

                if ($existingAnswers->count() === 4) {
                    foreach ($answers as $index => $answerData) {
                        $existingAnswers[$index]->update([
                            'content' => trim($answerData['content']),
                            'is_correct' => (bool) $answerData['is_correct'],
                            'order' => (int) ($answerData['order'] ?? ($index + 1)),
                        ]);
                    }
                } else {
                    $question->answers()->delete();
                    foreach ($answers as $index => $answerData) {
                        $question->answers()->create([
                            'content' => trim($answerData['content']),
                            'is_correct' => (bool) $answerData['is_correct'],
                            'order' => (int) ($answerData['order'] ?? ($index + 1)),
                        ]);
                    }
                }
            }

            return $question->fresh()->load(['subject:id,code,name', 'chapter:id,subject_id,name,order', 'answers']);
        });
    }

    public function delete(Question $question): void
    {
        if ($question->examQuestions()->exists() || $question->examResultQuestions()->exists()) {
            throw ValidationException::withMessages([
                'question' => ['Không thể xóa câu hỏi vì đang được sử dụng trong đề thi hoặc bài làm.'],
            ]);
        }

        DB::transaction(function () use ($question): void {
            $question->delete();
        });
    }

    /**
     * @param  array<int, int>  $ids
     */
    public function batchDelete(array $ids): int
    {
        $inUseCount = Question::query()
            ->whereIn('id', $ids)
            ->where(function ($query): void {
                $query->whereHas('examQuestions')
                    ->orWhereHas('examResultQuestions');
            })
            ->count();

        if ($inUseCount > 0) {
            throw ValidationException::withMessages([
                'ids' => ["Có {$inUseCount} câu hỏi đang được sử dụng trong đề thi hoặc bài làm nên không thể xóa."],
            ]);
        }

        return DB::transaction(function () use ($ids): int {
            return Question::query()->whereIn('id', $ids)->delete();
        });
    }

    /**
     * @return array{path: string, url: string}
     */
    public function uploadImage(UploadedFile $file): array
    {
        $path = $file->store('questions', 'public');

        return [
            'path' => $path,
            'url' => Storage::disk('public')->url($path),
        ];
    }
}
