<?php

namespace App\Services;

use App\Enums\ExamStatus;
use App\Models\Chapter;
use App\Models\Exam;
use App\Models\Question;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ExamService extends BaseService
{
    /**
     * @param  array<string, mixed>  $filters
     */
    public function paginate(array $filters = []): LengthAwarePaginator
    {
        $perPage = min(max((int) ($filters['per_page'] ?? 15), 1), 100);
        $search = trim((string) ($filters['search'] ?? ''));

        return Exam::query()
            ->with(['subject:id,code,name'])
            ->withCount(['examQuestions', 'criteria', 'sessions'])
            ->when(isset($filters['subject_id']) && $filters['subject_id'] !== '', function ($query) use ($filters): void {
                $query->where('subject_id', (int) $filters['subject_id']);
            })
            ->when(isset($filters['status']) && $filters['status'] !== '', function ($query) use ($filters): void {
                $query->where('status', (string) $filters['status']);
            })
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($subQuery) use ($search): void {
                    $subQuery->whereLike('title', "%{$search}%")
                        ->orWhereLike('code', "%{$search}%");
                });
            })
            ->latest('id')
            ->paginate($perPage);
    }

    public function getDetail(Exam $exam): Exam
    {
        return $exam
            ->load([
                'subject:id,code,name',
                'creator:id,name,email',
                'questions.answers',
                'criteria.chapter:id,subject_id,name,order',
            ])
            ->loadCount(['examQuestions', 'criteria', 'sessions']);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(User $actor, array $data): Exam
    {
        return DB::transaction(function () use ($actor, $data): Exam {
            $code = isset($data['code']) && trim((string) $data['code']) !== ''
                ? strtoupper(trim((string) $data['code']))
                : 'EX-'.$data['subject_id'].'-'.strtoupper(Str::random(6));

            $exam = Exam::create([
                'subject_id' => $data['subject_id'],
                'code' => $code,
                'title' => trim($data['title']),
                'description' => $data['description'] ?? null,
                'duration' => (int) $data['duration'],
                'total_questions' => 0,
                'pass_score' => $data['pass_score'] ?? 5.00,
                'shuffle_questions' => (bool) ($data['shuffle_questions'] ?? false),
                'shuffle_answers' => (bool) ($data['shuffle_answers'] ?? false),
                'status' => $data['status'] ?? ExamStatus::Draft->value,
                'created_by' => $actor->id,
            ]);

            return $exam->load(['subject:id,code,name'])->loadCount(['examQuestions', 'criteria', 'sessions']);
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(Exam $exam, array $data): Exam
    {
        if (isset($data['subject_id']) && (int) $data['subject_id'] !== $exam->subject_id && $exam->results()->exists()) {
            throw ValidationException::withMessages([
                'subject_id' => ['Không thể đổi môn học của đề thi đã có thí sinh làm bài.'],
            ]);
        }

        return DB::transaction(function () use ($exam, $data): Exam {
            if (isset($data['code']) && trim((string) $data['code']) !== '') {
                $data['code'] = strtoupper(trim((string) $data['code']));
            }

            if (isset($data['title'])) {
                $data['title'] = trim($data['title']);
            }

            $exam->update($data);

            return $exam->fresh()
                ->load(['subject:id,code,name'])
                ->loadCount(['examQuestions', 'criteria', 'sessions']);
        });
    }

    public function updateStatus(Exam $exam, string $status): Exam
    {
        if ($status === ExamStatus::Published->value
            && ! $exam->examQuestions()->exists()
            && ! $exam->criteria()->exists()
        ) {
            throw ValidationException::withMessages([
                'status' => ['Đề thi cần có ít nhất 1 câu hỏi cố định hoặc 1 tiêu chí ma trận trước khi xuất bản.'],
            ]);
        }

        return DB::transaction(function () use ($exam, $status): Exam {
            $exam->update(['status' => $status]);

            return $exam->fresh()
                ->load(['subject:id,code,name'])
                ->loadCount(['examQuestions', 'criteria', 'sessions']);
        });
    }

    public function delete(Exam $exam): void
    {
        if ($exam->sessions()->exists() || $exam->results()->exists()) {
            throw ValidationException::withMessages([
                'exam' => ['Không thể xóa đề thi vì đã được gán vào ca thi hoặc đã có bài làm.'],
            ]);
        }

        DB::transaction(function () use ($exam): void {
            $exam->delete();
        });
    }

    /**
     * @param  array<int, array<string, mixed>>  $questions
     */
    public function syncQuestions(Exam $exam, array $questions): Exam
    {
        if ($exam->results()->exists()) {
            throw ValidationException::withMessages([
                'questions' => ['Không thể thay đổi danh sách câu hỏi khi đề thi đã có thí sinh làm bài.'],
            ]);
        }

        $questionIds = collect($questions)->pluck('question_id')->map(fn ($id): int => (int) $id)->all();

        if ($questionIds !== []) {
            $invalidCount = Question::query()
                ->whereIn('id', $questionIds)
                ->where('subject_id', '!=', $exam->subject_id)
                ->count();

            if ($invalidCount > 0) {
                throw ValidationException::withMessages([
                    'questions' => ['Tất cả câu hỏi gán vào đề thi phải thuộc cùng môn học với đề thi.'],
                ]);
            }
        }

        return DB::transaction(function () use ($exam, $questions): Exam {
            $syncPayload = [];
            foreach ($questions as $index => $item) {
                $syncPayload[(int) $item['question_id']] = [
                    'score' => (float) ($item['score'] ?? 1.00),
                    'order' => (int) ($item['order'] ?? ($index + 1)),
                ];
            }

            $exam->questions()->sync($syncPayload);
            $exam->update(['total_questions' => count($syncPayload)]);

            return $this->getDetail($exam->fresh());
        });
    }

    /**
     * @param  array<int, array<string, mixed>>  $criteria
     */
    public function syncCriteria(Exam $exam, array $criteria): Exam
    {
        if ($exam->results()->exists()) {
            throw ValidationException::withMessages([
                'criteria' => ['Không thể thay đổi ma trận đề khi đề thi đã có thí sinh làm bài.'],
            ]);
        }

        $this->validateCriteriaAvailability($exam->subject_id, $criteria);

        return DB::transaction(function () use ($exam, $criteria): Exam {
            $exam->criteria()->delete();

            $totalCriteriaQuestions = 0;
            foreach ($criteria as $item) {
                $quantity = (int) $item['quantity'];
                $totalCriteriaQuestions += $quantity;

                $exam->criteria()->create([
                    'chapter_id' => $item['chapter_id'] ?? null,
                    'difficulty' => $item['difficulty'],
                    'quantity' => $quantity,
                    'score_per_question' => (float) ($item['score_per_question'] ?? 1.00),
                ]);
            }

            if (! $exam->examQuestions()->exists()) {
                $exam->update(['total_questions' => $totalCriteriaQuestions]);
            }

            return $this->getDetail($exam->fresh());
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function autoGenerate(User $actor, array $data): Exam
    {
        $subjectId = (int) $data['subject_id'];
        $criteria = $data['criteria'];

        $this->validateCriteriaAvailability($subjectId, $criteria);

        return DB::transaction(function () use ($actor, $data, $subjectId, $criteria): Exam {
            $code = isset($data['code']) && trim((string) $data['code']) !== ''
                ? strtoupper(trim((string) $data['code']))
                : 'EX-'.$subjectId.'-'.strtoupper(Str::random(6));

            $exam = Exam::create([
                'subject_id' => $subjectId,
                'code' => $code,
                'title' => trim($data['title']),
                'description' => $data['description'] ?? null,
                'duration' => (int) $data['duration'],
                'total_questions' => 0,
                'pass_score' => $data['pass_score'] ?? 5.00,
                'shuffle_questions' => (bool) ($data['shuffle_questions'] ?? true),
                'shuffle_answers' => (bool) ($data['shuffle_answers'] ?? true),
                'status' => ExamStatus::Draft->value,
                'created_by' => $actor->id,
            ]);

            $pickedQuestionIds = [];
            $syncPayload = [];
            $order = 1;

            foreach ($criteria as $index => $item) {
                $chapterId = isset($item['chapter_id']) ? (int) $item['chapter_id'] : null;
                $difficulty = (string) $item['difficulty'];
                $quantity = (int) $item['quantity'];
                $score = (float) ($item['score_per_question'] ?? 1.00);

                $exam->criteria()->create([
                    'chapter_id' => $chapterId,
                    'difficulty' => $difficulty,
                    'quantity' => $quantity,
                    'score_per_question' => $score,
                ]);

                $picked = Question::query()
                    ->where('subject_id', $subjectId)
                    ->where('status', 'active')
                    ->where('difficulty', $difficulty)
                    ->when($chapterId !== null, function ($query) use ($chapterId): void {
                        $query->where('chapter_id', $chapterId);
                    })
                    ->when($pickedQuestionIds !== [], function ($query) use ($pickedQuestionIds): void {
                        $query->whereNotIn('id', $pickedQuestionIds);
                    })
                    ->inRandomOrder()
                    ->limit($quantity)
                    ->pluck('id')
                    ->all();

                if (count($picked) < $quantity) {
                    throw ValidationException::withMessages([
                        "criteria.{$index}.quantity" => [
                            'Không đủ câu hỏi khả dụng không trùng lặp trong kho cho dòng ma trận thứ '.($index + 1).'.',
                        ],
                    ]);
                }

                foreach ($picked as $questionId) {
                    $pickedQuestionIds[] = $questionId;
                    $syncPayload[$questionId] = [
                        'score' => $score,
                        'order' => $order++,
                    ];
                }
            }

            $exam->questions()->sync($syncPayload);
            $exam->update(['total_questions' => count($syncPayload)]);

            return $this->getDetail($exam->fresh());
        });
    }

    /**
     * @param  array<int, array<string, mixed>>  $criteria
     */
    private function validateCriteriaAvailability(int $subjectId, array $criteria): void
    {
        $requiredByBucket = [];

        foreach ($criteria as $index => $item) {
            $chapterId = isset($item['chapter_id']) ? (int) $item['chapter_id'] : null;
            $difficulty = (string) $item['difficulty'];
            $quantity = (int) $item['quantity'];

            if ($chapterId !== null) {
                $belongsToSubject = Chapter::query()
                    ->where('id', $chapterId)
                    ->where('subject_id', $subjectId)
                    ->exists();

                if (! $belongsToSubject) {
                    throw ValidationException::withMessages([
                        "criteria.{$index}.chapter_id" => ['Chương trong ma trận không thuộc môn học của đề thi.'],
                    ]);
                }
            }

            $bucketKey = ($chapterId ?? 'all').':'.$difficulty;
            $requiredByBucket[$bucketKey] = ($requiredByBucket[$bucketKey] ?? 0) + $quantity;

            $available = Question::query()
                ->where('subject_id', $subjectId)
                ->where('status', 'active')
                ->where('difficulty', $difficulty)
                ->when($chapterId !== null, function ($query) use ($chapterId): void {
                    $query->where('chapter_id', $chapterId);
                })
                ->count();

            if ($requiredByBucket[$bucketKey] > $available) {
                throw ValidationException::withMessages([
                    "criteria.{$index}.quantity" => [
                        "Kho câu hỏi chỉ có {$available} câu độ khó '{$difficulty}', không đủ {$requiredByBucket[$bucketKey]} câu yêu cầu.",
                    ],
                ]);
            }
        }
    }
}
