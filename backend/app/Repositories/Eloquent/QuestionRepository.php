<?php

namespace App\Repositories\Eloquent;

use App\Models\Answer;
use App\Models\Chapter;
use App\Models\Question;
use App\Repositories\Contracts\QuestionRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class QuestionRepository extends BaseRepository implements QuestionRepositoryInterface
{
    public function __construct(Question $model)
    {
        parent::__construct($model);
    }

    /**
     * @param  array{search?: ?string, format?: ?string}  $filters
     */
    public function paginateForChapter(int $chapterId, array $filters, int $perPage = 10): LengthAwarePaginator
    {
        Chapter::query()->findOrFail($chapterId);
        $query = Question::query()
            ->where('chapter_id', $chapterId)
            ->with('answers');
        $search = mb_strtolower(trim((string) ($filters['search'] ?? '')), 'UTF-8');

        if ($search !== '') {
            $query->whereRaw('LOWER(content) LIKE ?', ['%'.$search.'%']);
        }

        if (! empty($filters['format'])) {
            $query->where('type', str_replace('-', '_', $filters['format']));
        }

        return $query->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(max(1, min($perPage, 100)));
    }

    public function findForChapter(int $chapterId, int|string $questionId): Question
    {
        return Question::query()
            ->where('chapter_id', $chapterId)
            ->with('answers')
            ->findOrFail($questionId);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function createForChapter(int $chapterId, array $data): Question
    {
        $chapter = Chapter::query()->findOrFail($chapterId);

        return DB::transaction(function () use ($chapter, $data): Question {
            $question = $chapter->questions()->create([
                'subject_id' => $chapter->subject_id,
                'content' => $data['stem'],
                'type' => str_replace('-', '_', $data['format']),
                'difficulty' => $data['difficulty'] ?? 'medium',
                'explanation' => $data['explanation'] ?? null,
                'status' => 'active',
            ]);

            $this->syncAnswers($question, $data);

            return $question->load('answers');
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function updateForChapter(int $chapterId, int|string $questionId, array $data): Question
    {
        return DB::transaction(function () use ($chapterId, $questionId, $data): Question {
            $question = $this->findForChapter($chapterId, $questionId);
            $question->update([
                'content' => $data['stem'],
                'type' => str_replace('-', '_', $data['format']),
                'difficulty' => $data['difficulty'] ?? 'medium',
                'explanation' => $data['explanation'] ?? null,
            ]);
            $this->syncAnswers($question, $data);

            return $question->load('answers');
        });
    }

    public function deleteForChapter(int $chapterId, int|string $questionId): bool
    {
        return (bool) $this->findForChapter($chapterId, $questionId)->delete();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function syncAnswers(Question $question, array $data): void
    {
        $question->answers()->delete();

        $options = match ($data['format']) {
            'single-choice' => $data['options'] ?? [],
            'true-false' => ['Đúng', 'Sai'],
            default => isset($data['answer']) && $data['answer'] !== '' ? [$data['answer']] : [],
        };

        foreach ($options as $index => $content) {
            Answer::query()->create([
                'question_id' => $question->id,
                'content' => $content,
                'is_correct' => $content === ($data['answer'] ?? null),
                'order' => $index + 1,
            ]);
        }
    }
}
