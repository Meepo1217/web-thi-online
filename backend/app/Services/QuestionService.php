<?php

namespace App\Services;

use App\Models\Chapter;
use App\Models\Question;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class QuestionService extends BaseService
{
    /**
     * @param  array<string, mixed>  $filters
     */
    public function paginate(User $actor, array $filters = []): LengthAwarePaginator
    {
        $perPage = min(max((int) ($filters['per_page'] ?? 15), 1), 100);
        $search = trim((string) ($filters['search'] ?? ''));

        return Question::query()
            ->visibleTo($actor)
            ->with([
                'subject:id,code,name',
                'chapter:id,subject_id,name,order',
                'creator:id,name,email',
                'answers',
            ])
            ->withCount('examQuestions')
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
    public function create(User $actor, array $data, ?UploadedFile $imageFile = null): Question
    {
        $content = $this->sanitizeRichContent((string) $data['content']);
        if ($content === null || $content === '') {
            throw ValidationException::withMessages([
                'content' => ['Nội dung câu hỏi không được để trống.'],
            ]);
        }

        $uploadedPath = null;
        if ($imageFile !== null) {
            $uploadedPath = $this->uploadImage($imageFile)['path'];
        }

        try {
            return DB::transaction(function () use ($actor, $data, $content, $uploadedPath): Question {
                $question = Question::create([
                    'subject_id' => $data['subject_id'],
                    'chapter_id' => $data['chapter_id'] ?? null,
                    'content' => $content,
                    'type' => 'single_choice',
                    'difficulty' => $data['difficulty'],
                    'image' => $uploadedPath ?? ($data['image'] ?? null),
                    'explanation' => $this->sanitizeRichContent($data['explanation'] ?? null),
                    'created_by' => $actor->id,
                    'status' => $data['status'] ?? 'active',
                ]);

                foreach ($data['answers'] as $index => $answerData) {
                    $answerContent = $this->sanitizeRichContent((string) $answerData['content']) ?? '';
                    $question->answers()->create([
                        'content' => $answerContent,
                        'is_correct' => (bool) $answerData['is_correct'],
                        'order' => (int) ($answerData['order'] ?? ($index + 1)),
                    ]);
                }

                return $question->load(['subject:id,code,name', 'chapter:id,subject_id,name,order', 'answers']);
            });
        } catch (\Throwable $exception) {
            $this->deleteStoredImage($uploadedPath);
            throw $exception;
        }
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(Question $question, array $data, ?UploadedFile $imageFile = null): Question
    {
        $answers = $data['answers'] ?? null;
        $removeImage = (bool) ($data['remove_image'] ?? false);
        unset($data['answers'], $data['image_file'], $data['remove_image']);

        if (array_key_exists('content', $data)) {
            $sanitizedContent = $this->sanitizeRichContent((string) $data['content']);
            if ($sanitizedContent === null || $sanitizedContent === '') {
                throw ValidationException::withMessages([
                    'content' => ['Nội dung câu hỏi không được để trống.'],
                ]);
            }
            $data['content'] = $sanitizedContent;
        }

        if (array_key_exists('explanation', $data)) {
            $data['explanation'] = $this->sanitizeRichContent($data['explanation']);
        }

        $previousImage = $question->image;
        $oldImageToDelete = null;
        $newUploadedPath = null;

        if ($imageFile !== null) {
            $newUploadedPath = $this->uploadImage($imageFile)['path'];
            $data['image'] = $newUploadedPath;
            $oldImageToDelete = $previousImage;
        } elseif ($removeImage) {
            $data['image'] = null;
            $oldImageToDelete = $previousImage;
        } elseif (array_key_exists('image', $data) && $data['image'] !== $previousImage) {
            $oldImageToDelete = $previousImage;
        }

        try {
            $updatedQuestion = DB::transaction(function () use ($question, $data, $answers): Question {
                $data['type'] = 'single_choice';
                $question->update($data);

                if (is_array($answers)) {
                    $existingAnswers = $question->answers()->orderBy('order')->orderBy('id')->get()->values();

                    if ($existingAnswers->count() === 4) {
                        foreach ($answers as $index => $answerData) {
                            $existingAnswers[$index]->update([
                                'content' => $this->sanitizeRichContent((string) $answerData['content']) ?? '',
                                'is_correct' => (bool) $answerData['is_correct'],
                                'order' => (int) ($answerData['order'] ?? ($index + 1)),
                            ]);
                        }
                    } else {
                        $question->answers()->delete();
                        foreach ($answers as $index => $answerData) {
                            $question->answers()->create([
                                'content' => $this->sanitizeRichContent((string) $answerData['content']) ?? '',
                                'is_correct' => (bool) $answerData['is_correct'],
                                'order' => (int) ($answerData['order'] ?? ($index + 1)),
                            ]);
                        }
                    }
                }

                return $question->fresh()->load(['subject:id,code,name', 'chapter:id,subject_id,name,order', 'answers']);
            });
        } catch (\Throwable $exception) {
            $this->deleteStoredImage($newUploadedPath);
            throw $exception;
        }

        if ($oldImageToDelete !== null && $oldImageToDelete !== $updatedQuestion->image) {
            $this->deleteStoredImage($oldImageToDelete);
        }

        return $updatedQuestion;
    }

    public function delete(Question $question): void
    {
        if ($question->examQuestions()->exists() || $question->examResultQuestions()->exists()) {
            throw ValidationException::withMessages([
                'question' => ['Không thể xóa câu hỏi vì đang được sử dụng trong đề thi hoặc bài làm.'],
            ]);
        }

        $imagePath = $question->image;

        DB::transaction(function () use ($question): void {
            $question->delete();
        });

        $this->deleteStoredImage($imagePath);
    }

    /**
     * @param  array<int, int>  $ids
     */
    public function batchDelete(User $actor, array $ids): int
    {
        if (! $this->isAdmin($actor)) {
            $unauthorizedExists = Question::query()
                ->whereIn('id', $ids)
                ->where(function ($query) use ($actor): void {
                    $query->whereNull('created_by')
                        ->orWhere('created_by', '!=', $actor->id);
                })
                ->exists();

            if ($unauthorizedExists) {
                throw new AuthorizationException('Bạn không có quyền xóa câu hỏi do giảng viên khác tạo.');
            }
        }

        $inUseCount = Question::query()
            ->visibleTo($actor)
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

        $imagePaths = Question::query()
            ->visibleTo($actor)
            ->whereIn('id', $ids)
            ->whereNotNull('image')
            ->pluck('image')
            ->all();

        $deletedCount = DB::transaction(function () use ($actor, $ids): int {
            return Question::query()->visibleTo($actor)->whereIn('id', $ids)->delete();
        });

        foreach ($imagePaths as $imagePath) {
            $this->deleteStoredImage(is_string($imagePath) ? $imagePath : null);
        }

        return $deletedCount;
    }

    /**
     * @return array{path: string, url: string, markdown: string, original_name: string, size: int}
     */
    public function uploadImage(UploadedFile $file): array
    {
        $path = $file->store('questions', 'public');
        $url = url('storage/'.ltrim($path, '/'));

        return [
            'path' => $path,
            'url' => $url,
            'markdown' => "![Hình minh họa]({$url})",
            'original_name' => $file->getClientOriginalName(),
            'size' => (int) $file->getSize(),
        ];
    }

    /**
     * Thống kê số câu hỏi active khả dụng theo từng chương và độ khó của 1 môn học.
     *
     * @return array<string, mixed>
     */
    public function getAvailabilityStats(User $actor, int $subjectId): array
    {
        $chapters = Chapter::query()
            ->where('subject_id', $subjectId)
            ->orderBy('order')
            ->orderBy('id')
            ->get(['id', 'subject_id', 'name', 'order']);

        $rows = Question::query()
            ->visibleTo($actor)
            ->where('subject_id', $subjectId)
            ->where('status', 'active')
            ->selectRaw('chapter_id, difficulty, COUNT(*) as total')
            ->groupBy('chapter_id', 'difficulty')
            ->get();

        $byChapter = [];
        $totals = ['easy' => 0, 'medium' => 0, 'hard' => 0, 'total' => 0];
        $unassigned = ['easy' => 0, 'medium' => 0, 'hard' => 0, 'total' => 0];

        foreach ($rows as $row) {
            $diff = (string) $row->difficulty;
            $count = (int) $row->total;

            if (! isset($totals[$diff])) {
                continue;
            }

            $totals[$diff] += $count;
            $totals['total'] += $count;

            if ($row->chapter_id === null) {
                $unassigned[$diff] += $count;
                $unassigned['total'] += $count;
            } else {
                $cid = (int) $row->chapter_id;
                if (! isset($byChapter[$cid])) {
                    $byChapter[$cid] = ['easy' => 0, 'medium' => 0, 'hard' => 0, 'total' => 0];
                }
                $byChapter[$cid][$diff] += $count;
                $byChapter[$cid]['total'] += $count;
            }
        }

        $chapterStats = $chapters->map(function (Chapter $chapter) use ($byChapter): array {
            $counts = $byChapter[$chapter->id] ?? ['easy' => 0, 'medium' => 0, 'hard' => 0, 'total' => 0];

            return [
                'id' => $chapter->id,
                'name' => $chapter->name,
                'order' => $chapter->order,
                'easy' => $counts['easy'],
                'medium' => $counts['medium'],
                'hard' => $counts['hard'],
                'total' => $counts['total'],
            ];
        })->values()->all();

        return [
            'subject_id' => $subjectId,
            'totals' => $totals,
            'unassigned' => $unassigned,
            'chapters' => $chapterStats,
        ];
    }

    /**
     * Rút ngẫu nhiên câu hỏi theo mức độ (easy/medium/hard) — đối chiếu question_generate_random_sq.txt.
     *
     * @param  array<string, mixed>  $params
     * @return Collection<int, Question>
     */
    public function generateRandom(User $actor, array $params): Collection
    {
        $subjectId = (int) $params['subject_id'];
        $chapterId = isset($params['chapter_id']) && $params['chapter_id'] !== '' ? (int) $params['chapter_id'] : null;

        $requested = [
            'easy' => (int) ($params['easy'] ?? 0),
            'medium' => (int) ($params['medium'] ?? 0),
            'hard' => (int) ($params['hard'] ?? 0),
        ];

        if (array_sum($requested) === 0) {
            throw ValidationException::withMessages([
                'quantity' => ['Vui lòng nhập ít nhất 1 câu hỏi ở một mức độ (easy, medium hoặc hard).'],
            ]);
        }

        $pickedIds = [];
        foreach ($requested as $difficulty => $qty) {
            if ($qty <= 0) {
                continue;
            }

            $ids = Question::query()
                ->visibleTo($actor)
                ->where('subject_id', $subjectId)
                ->where('status', 'active')
                ->where('difficulty', $difficulty)
                ->when($chapterId !== null, function ($query) use ($chapterId): void {
                    $query->where('chapter_id', $chapterId);
                })
                ->inRandomOrder()
                ->limit($qty)
                ->pluck('id')
                ->all();

            if (count($ids) < $qty) {
                $available = count($ids);
                throw ValidationException::withMessages([
                    $difficulty => ["Ngân hàng không đủ câu hỏi mức '{$difficulty}': chỉ có {$available} câu, yêu cầu {$qty} câu."],
                ]);
            }

            $pickedIds = array_merge($pickedIds, $ids);
        }

        shuffle($pickedIds);

        return Question::query()
            ->with(['subject:id,code,name', 'chapter:id,subject_id,name,order', 'answers'])
            ->whereIn('id', $pickedIds)
            ->get()
            ->sortBy(fn (Question $q): int => (int) array_search($q->id, $pickedIds, true))
            ->values();
    }

    /**
     * Lọc các thẻ/thuộc tính XSS nguy hiểm nhưng giữ nguyên Markdown, LaTeX,
     * ký hiệu toán học (<, >), thẻ <u>/<sup>/<sub>, bảng và khối code.
     */
    public function sanitizeRichContent(?string $content): ?string
    {
        if ($content === null) {
            return null;
        }

        $cleaned = preg_replace(
            '#<(script|style|iframe|object|embed)\b[^>]*>.*?</\1>#is',
            '',
            $content
        ) ?? $content;

        $cleaned = preg_replace(
            '#<(script|style|iframe|object|embed)\b[^>]*\/?>#is',
            '',
            $cleaned
        ) ?? $cleaned;

        $cleaned = preg_replace_callback(
            '#<([a-z][a-z0-9]*)(\s[^>]*)?>#i',
            static function (array $matches): string {
                $tag = $matches[1];
                $attrs = $matches[2] ?? '';

                if ($attrs === '') {
                    return "<{$tag}>";
                }

                $attrs = preg_replace('/\s+on[a-z]+\s*=\s*(?:"[^"]*"|\'[^\']*\'|[^\s>]+)/i', '', $attrs) ?? $attrs;
                $attrs = preg_replace('/javascript\s*:/i', '', $attrs) ?? $attrs;

                return "<{$tag}{$attrs}>";
            },
            $cleaned
        ) ?? $cleaned;

        $cleaned = preg_replace('/\]\(\s*javascript\s*:[^)]*\)/i', ']()', $cleaned) ?? $cleaned;

        return trim($cleaned);
    }

    private function deleteStoredImage(?string $path): void
    {
        if ($path === null || $path === '') {
            return;
        }

        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
            return;
        }

        $normalized = ltrim($path, '/');
        if (! str_starts_with($normalized, 'questions/') || str_contains($normalized, '..')) {
            return;
        }

        Storage::disk('public')->delete($normalized);
    }
}
