<?php

namespace App\Services;

use App\Enums\ExamStatus;
use App\Models\Chapter;
use App\Models\Exam;
use App\Models\ExamCriterion;
use App\Models\ExamQuestion;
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
    public function paginate(User $actor, array $filters = []): LengthAwarePaginator
    {
        $perPage = min(max((int) ($filters['per_page'] ?? 15), 1), 100);
        $search = trim((string) ($filters['search'] ?? ''));

        return Exam::query()
            ->visibleTo($actor)
            ->with(['subject:id,code,name', 'chapter:id,subject_id,name,order', 'creator:id,name,email'])
            ->withCount(['examQuestions', 'criteria', 'sessions'])
            ->when(
                $this->isAdmin($actor) && isset($filters['created_by']) && $filters['created_by'] !== '',
                function ($query) use ($filters): void {
                    $query->where('created_by', (int) $filters['created_by']);
                }
            )
            ->when(isset($filters['subject_id']) && $filters['subject_id'] !== '', function ($query) use ($filters): void {
                $query->where('subject_id', (int) $filters['subject_id']);
            })
            ->when(isset($filters['chapter_id']) && $filters['chapter_id'] !== '', function ($query) use ($filters): void {
                $query->where('chapter_id', (int) $filters['chapter_id']);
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
                'chapter:id,subject_id,name,order',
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
        $subjectId = (int) $data['subject_id'];
        $chapterId = isset($data['chapter_id']) && $data['chapter_id'] !== '' ? (int) $data['chapter_id'] : null;
        $this->assertChapterBelongsToSubject($chapterId, $subjectId);

        return DB::transaction(function () use ($actor, $data, $subjectId, $chapterId): Exam {
            $code = isset($data['code']) && trim((string) $data['code']) !== ''
                ? strtoupper(trim((string) $data['code']))
                : 'EX-'.$subjectId.'-'.strtoupper(Str::random(6));

            $exam = Exam::create([
                'subject_id' => $subjectId,
                'chapter_id' => $chapterId,
                'code' => $code,
                'title' => trim($data['title']),
                'description' => $data['description'] ?? null,
                'duration' => (int) $data['duration'],
                'total_questions' => 0,
                'pass_score' => $data['pass_score'] ?? 5.00,
                'shuffle_questions' => (bool) ($data['shuffle_questions'] ?? false),
                'shuffle_answers' => (bool) ($data['shuffle_answers'] ?? false),
                'status' => $data['status'] ?? ExamStatus::Published->value,
                'created_by' => $actor->id,
            ]);

            return $exam->load(['subject:id,code,name', 'chapter:id,subject_id,name,order'])->loadCount(['examQuestions', 'criteria', 'sessions']);
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(Exam $exam, array $data): Exam
    {
        $targetSubjectId = isset($data['subject_id']) ? (int) $data['subject_id'] : $exam->subject_id;
        if (isset($data['subject_id']) && $targetSubjectId !== $exam->subject_id && $exam->results()->exists()) {
            throw ValidationException::withMessages([
                'subject_id' => ['Không thể đổi môn học của đề thi đã có thí sinh làm bài.'],
            ]);
        }

        if (array_key_exists('chapter_id', $data)) {
            $targetChapterId = $data['chapter_id'] !== null && $data['chapter_id'] !== '' ? (int) $data['chapter_id'] : null;
            $this->assertChapterBelongsToSubject($targetChapterId, $targetSubjectId);
            $data['chapter_id'] = $targetChapterId;
        } elseif ($targetSubjectId !== $exam->subject_id && $exam->chapter_id !== null) {
            $data['chapter_id'] = null;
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
                ->load(['subject:id,code,name', 'chapter:id,subject_id,name,order'])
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
    public function syncQuestions(User $actor, Exam $exam, array $questions): Exam
    {
        if ($exam->results()->exists()) {
            throw ValidationException::withMessages([
                'questions' => ['Không thể thay đổi danh sách câu hỏi khi đề thi đã có thí sinh làm bài.'],
            ]);
        }

        $questionIds = collect($questions)
            ->pluck('question_id')
            ->map(fn ($id): int => (int) $id)
            ->unique()
            ->values()
            ->all();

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

            if (! $this->isAdmin($actor)) {
                $accessibleCount = Question::query()
                    ->visibleTo($actor)
                    ->whereIn('id', $questionIds)
                    ->count();

                if ($accessibleCount !== count($questionIds)) {
                    throw ValidationException::withMessages([
                        'questions' => ['Bạn chỉ được gán các câu hỏi do chính mình tạo vào đề thi.'],
                    ]);
                }
            }
        }

        return DB::transaction(function () use ($exam, $questions): Exam {
            $now = now();
            $rows = [];
            $seen = [];

            foreach ($questions as $index => $item) {
                $qId = (int) $item['question_id'];
                if (isset($seen[$qId])) {
                    continue;
                }
                $seen[$qId] = true;
                $rows[] = [
                    'exam_id' => $exam->id,
                    'question_id' => $qId,
                    'score' => (float) ($item['score'] ?? 1.00),
                    'order' => (int) ($item['order'] ?? ($index + 1)),
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }

            $exam->examQuestions()->delete();
            if ($rows !== []) {
                ExamQuestion::query()->insert($rows);
            }
            $exam->update(['total_questions' => count($rows)]);

            return $this->getDetail($exam->fresh());
        });
    }

    /**
     * @param  array<int, array<string, mixed>>  $criteria
     */
    public function syncCriteria(User $actor, Exam $exam, array $criteria): Exam
    {
        if ($exam->results()->exists()) {
            throw ValidationException::withMessages([
                'criteria' => ['Không thể thay đổi ma trận đề khi đề thi đã có thí sinh làm bài.'],
            ]);
        }

        $this->validateCriteriaAvailability($actor, $exam->subject_id, $criteria);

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
     * @return Exam|array<int, Exam>
     */
    public function autoGenerate(User $actor, array $data): Exam|array
    {
        $sourceSubjectId = (int) $data['subject_id'];
        $targetSubjectId = isset($data['target_subject_id']) && $data['target_subject_id'] !== ''
            ? (int) $data['target_subject_id']
            : $sourceSubjectId;
        $targetChapterId = isset($data['chapter_id']) && $data['chapter_id'] !== ''
            ? (int) $data['chapter_id']
            : null;
        $criteria = $data['criteria'];
        $variantCount = max(1, min(10, (int) ($data['variant_count'] ?? 1)));
        $status = (string) ($data['status'] ?? ExamStatus::Published->value);
        $totalRequested = array_sum(array_map(fn (array $item): int => (int) $item['quantity'], $criteria));
        $defaultScore = $totalRequested > 0 ? round(10 / $totalRequested, 2) : 1.00;

        $this->assertChapterBelongsToSubject($targetChapterId, $targetSubjectId);

        // 1. Kiểm tra toàn bộ chapter_id trong criteria chỉ bằng 1 câu query duy nhất
        $criteriaChapterIds = collect($criteria)
            ->pluck('chapter_id')
            ->filter(fn ($id): bool => $id !== null && $id !== '')
            ->map(fn ($id): int => (int) $id)
            ->unique()
            ->values()
            ->all();

        if ($criteriaChapterIds !== []) {
            $validChapterIds = Chapter::query()
                ->where('subject_id', $sourceSubjectId)
                ->whereIn('id', $criteriaChapterIds)
                ->pluck('id')
                ->all();

            $validChapterLookup = array_flip($validChapterIds);
            foreach ($criteria as $index => $item) {
                $cid = isset($item['chapter_id']) && $item['chapter_id'] !== '' ? (int) $item['chapter_id'] : null;
                if ($cid !== null && ! isset($validChapterLookup[$cid])) {
                    throw ValidationException::withMessages([
                        "criteria.{$index}.chapter_id" => ['Chương trong ma trận không thuộc môn học của đề thi.'],
                    ]);
                }
            }
        }

        // 2. Lấy toàn bộ kho câu hỏi khả dụng của môn nguồn chỉ bằng 1 câu query (tránh 80+ round-trip)
        $candidateQuestions = Question::query()
            ->visibleTo($actor)
            ->where('subject_id', $sourceSubjectId)
            ->where('status', 'active')
            ->get(['id', 'chapter_id', 'difficulty']);

        // Kiểm tra đủ số lượng câu hỏi trong bộ nhớ
        $requiredByBucket = [];
        foreach ($criteria as $index => $item) {
            $chapterId = isset($item['chapter_id']) && $item['chapter_id'] !== '' ? (int) $item['chapter_id'] : null;
            $difficulty = isset($item['difficulty']) && $item['difficulty'] !== '' ? (string) $item['difficulty'] : null;
            $quantity = (int) $item['quantity'];

            $bucketKey = ($chapterId ?? 'all').':'.($difficulty ?? 'any');
            $requiredByBucket[$bucketKey] = ($requiredByBucket[$bucketKey] ?? 0) + $quantity;

            $available = $candidateQuestions
                ->filter(function (Question $q) use ($chapterId, $difficulty): bool {
                    if ($chapterId !== null && (int) $q->chapter_id !== $chapterId) {
                        return false;
                    }
                    if ($difficulty !== null && (string) $q->difficulty !== $difficulty) {
                        return false;
                    }

                    return true;
                })
                ->count();

            if ($requiredByBucket[$bucketKey] > $available) {
                $diffLabel = $difficulty ?? 'bất kỳ';
                throw ValidationException::withMessages([
                    "criteria.{$index}.quantity" => [
                        "Kho câu hỏi chỉ có {$available} câu độ khó '{$diffLabel}', không đủ {$requiredByBucket[$bucketKey]} câu yêu cầu.",
                    ],
                ]);
            }
        }

        return DB::transaction(function () use ($actor, $data, $targetSubjectId, $targetChapterId, $criteria, $variantCount, $status, $defaultScore, $candidateQuestions): Exam|array {
            $baseCode = isset($data['code']) && trim((string) $data['code']) !== ''
                ? strtoupper(trim((string) $data['code']))
                : 'EX-'.$targetSubjectId.'-'.strtoupper(Str::random(5));

            $generatedExams = [];
            $now = now();

            for ($variant = 1; $variant <= $variantCount; $variant++) {
                $variantNumber = 100 + $variant;
                $code = $variantCount > 1 ? "{$baseCode}-{$variantNumber}" : $baseCode;
                $title = $variantCount > 1
                    ? trim($data['title'])." (Mã đề {$variantNumber})"
                    : trim($data['title']);

                $pickedEntries = [];
                $pickedLookup = [];
                $criteriaRowsToInsert = [];

                foreach ($criteria as $index => $item) {
                    $chapterId = isset($item['chapter_id']) && $item['chapter_id'] !== '' ? (int) $item['chapter_id'] : null;
                    $difficulty = isset($item['difficulty']) && $item['difficulty'] !== '' ? (string) $item['difficulty'] : null;
                    $quantity = (int) $item['quantity'];
                    $score = (float) ($item['score_per_question'] ?? $defaultScore);

                    if ($difficulty !== null) {
                        $criteriaRowsToInsert[] = [
                            'chapter_id' => $chapterId,
                            'difficulty' => $difficulty,
                            'quantity' => $quantity,
                            'score_per_question' => $score,
                            'created_at' => $now,
                            'updated_at' => $now,
                        ];
                    }

                    $matchingIds = $candidateQuestions
                        ->filter(function (Question $q) use ($chapterId, $difficulty, $pickedLookup): bool {
                            if (isset($pickedLookup[$q->id])) {
                                return false;
                            }
                            if ($chapterId !== null && (int) $q->chapter_id !== $chapterId) {
                                return false;
                            }
                            if ($difficulty !== null && (string) $q->difficulty !== $difficulty) {
                                return false;
                            }

                            return true;
                        })
                        ->pluck('id')
                        ->all();

                    if (count($matchingIds) < $quantity) {
                        throw ValidationException::withMessages([
                            "criteria.{$index}.quantity" => [
                                'Không đủ câu hỏi khả dụng không trùng lặp trong kho cho dòng ma trận thứ '.($index + 1).'.',
                            ],
                        ]);
                    }

                    shuffle($matchingIds);
                    $picked = array_slice($matchingIds, 0, $quantity);

                    foreach ($picked as $questionId) {
                        $pickedLookup[$questionId] = true;
                        $pickedEntries[] = [
                            'question_id' => $questionId,
                            'score' => $score,
                        ];
                    }
                }

                if ((bool) ($data['shuffle_questions'] ?? true)) {
                    shuffle($pickedEntries);
                }

                $exam = Exam::create([
                    'subject_id' => $targetSubjectId,
                    'chapter_id' => $targetChapterId,
                    'code' => $code,
                    'title' => $title,
                    'description' => $data['description'] ?? null,
                    'duration' => (int) $data['duration'],
                    'total_questions' => count($pickedEntries),
                    'pass_score' => $data['pass_score'] ?? 5.00,
                    'shuffle_questions' => (bool) ($data['shuffle_questions'] ?? true),
                    'shuffle_answers' => (bool) ($data['shuffle_answers'] ?? true),
                    'status' => $status,
                    'created_by' => $actor->id,
                ]);

                if ($criteriaRowsToInsert !== []) {
                    foreach ($criteriaRowsToInsert as &$cRow) {
                        $cRow['exam_id'] = $exam->id;
                    }
                    unset($cRow);
                    ExamCriterion::query()->insert($criteriaRowsToInsert);
                }

                if ($pickedEntries !== []) {
                    $examQuestionRows = [];
                    foreach ($pickedEntries as $idx => $entry) {
                        $examQuestionRows[] = [
                            'exam_id' => $exam->id,
                            'question_id' => $entry['question_id'],
                            'score' => $entry['score'],
                            'order' => $idx + 1,
                            'created_at' => $now,
                            'updated_at' => $now,
                        ];
                    }
                    ExamQuestion::query()->insert($examQuestionRows);
                }

                $exam->load(['subject:id,code,name', 'chapter:id,subject_id,name,order', 'questions', 'criteria']);
                $generatedExams[] = $exam;
            }

            return $variantCount === 1 ? $generatedExams[0] : $generatedExams;
        });
    }

    private function assertChapterBelongsToSubject(?int $chapterId, int $subjectId): void
    {
        if ($chapterId === null) {
            return;
        }

        $belongsToSubject = Chapter::query()
            ->where('id', $chapterId)
            ->where('subject_id', $subjectId)
            ->exists();

        if (! $belongsToSubject) {
            throw ValidationException::withMessages([
                'chapter_id' => ['Chương lưu đề không thuộc môn học đã chọn.'],
            ]);
        }
    }

    /**
     * @param  array<int, array<string, mixed>>  $criteria
     */
    private function validateCriteriaAvailability(User $actor, int $subjectId, array $criteria): void
    {
        $requiredByBucket = [];

        foreach ($criteria as $index => $item) {
            $chapterId = isset($item['chapter_id']) && $item['chapter_id'] !== '' ? (int) $item['chapter_id'] : null;
            $difficulty = isset($item['difficulty']) && $item['difficulty'] !== '' ? (string) $item['difficulty'] : null;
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

            $bucketKey = ($chapterId ?? 'all').':'.($difficulty ?? 'any');
            $requiredByBucket[$bucketKey] = ($requiredByBucket[$bucketKey] ?? 0) + $quantity;

            $available = Question::query()
                ->visibleTo($actor)
                ->where('subject_id', $subjectId)
                ->where('status', 'active')
                ->when($difficulty !== null, function ($query) use ($difficulty): void {
                    $query->where('difficulty', $difficulty);
                })
                ->when($chapterId !== null, function ($query) use ($chapterId): void {
                    $query->where('chapter_id', $chapterId);
                })
                ->count();

            if ($requiredByBucket[$bucketKey] > $available) {
                $diffLabel = $difficulty ?? 'bất kỳ';
                throw ValidationException::withMessages([
                    "criteria.{$index}.quantity" => [
                        "Kho câu hỏi chỉ có {$available} câu độ khó '{$diffLabel}', không đủ {$requiredByBucket[$bucketKey]} câu yêu cầu.",
                    ],
                ]);
            }
        }
    }
}
