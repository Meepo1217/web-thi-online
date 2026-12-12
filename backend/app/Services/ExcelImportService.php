<?php

namespace App\Services;

use App\Enums\QuestionDifficulty;
use App\Models\Chapter;
use App\Models\Exam;
use App\Models\Question;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use Throwable;

class ExcelImportService extends BaseService
{
    public function __construct(
        private readonly ExamService $examService
    ) {}

    /**
     * Nhập danh sách câu hỏi từ file Excel (.xlsx/.xls) vào Ngân hàng câu hỏi.
     *
     * @return array{imported_count: int, replaced_count: int, questions: Collection<int, Question>}
     */
    public function importQuestions(
        User $actor,
        UploadedFile $file,
        int $subjectId,
        ?int $chapterId = null,
        string $mode = 'append'
    ): array {
        $this->assertChapterBelongsToSubject($chapterId, $subjectId);

        $parsedRows = $this->parseExcelRows($file);

        return DB::transaction(function () use ($actor, $subjectId, $chapterId, $mode, $parsedRows): array {
            $replacedCount = 0;

            if ($mode === 'replace') {
                $existingQuery = Question::query()
                    ->visibleTo($actor)
                    ->where('subject_id', $subjectId)
                    ->when(
                        $chapterId !== null,
                        fn ($q) => $q->where('chapter_id', $chapterId),
                        fn ($q) => $q->whereNull('chapter_id')
                    );

                $lockedExists = (clone $existingQuery)
                    ->where(function ($q): void {
                        $q->whereHas('examQuestions')->orWhereHas('studentAnswers');
                    })
                    ->exists();

                if ($lockedExists) {
                    throw ValidationException::withMessages([
                        'mode' => [
                            'Không thể dùng chế độ "Thay thế toàn bộ" vì một số câu hỏi hiện có đã được gắn vào đề thi hoặc bài làm. Vui lòng chọn "Thêm nối tiếp".',
                        ],
                    ]);
                }

                $replacedCount = $existingQuery->delete();
            }

            $createdIds = [];
            foreach ($parsedRows as $row) {
                $question = $this->createQuestionFromRow($actor, $subjectId, $chapterId, $row);
                $createdIds[] = $question->id;
            }

            $questions = Question::query()
                ->whereIn('id', $createdIds)
                ->with(['subject:id,code,name', 'chapter:id,subject_id,name,order', 'answers'])
                ->orderBy('id')
                ->get();

            return [
                'imported_count' => count($createdIds),
                'replaced_count' => $replacedCount,
                'questions' => $questions,
            ];
        });
    }

    /**
     * Nhập câu hỏi từ file Excel (.xlsx/.xls) trực tiếp vào một Đề thi cụ thể
     * (đồng thời lưu câu hỏi vào Ngân hàng câu hỏi của môn học đó).
     *
     * @return array{imported_count: int, exam: Exam}
     */
    public function importIntoExam(
        User $actor,
        Exam $exam,
        UploadedFile $file,
        ?int $chapterId = null,
        string $mode = 'append'
    ): array {
        if ($exam->results()->exists()) {
            throw ValidationException::withMessages([
                'exam' => ['Không thể nhập thêm hoặc thay thế câu hỏi vì đề thi đã có thí sinh làm bài.'],
            ]);
        }

        $targetChapterId = $chapterId ?? $exam->chapter_id;
        $this->assertChapterBelongsToSubject($targetChapterId, $exam->subject_id);

        $parsedRows = $this->parseExcelRows($file);

        return DB::transaction(function () use ($actor, $exam, $targetChapterId, $mode, $parsedRows): array {
            $createdEntries = [];

            foreach ($parsedRows as $row) {
                $question = $this->createQuestionFromRow($actor, $exam->subject_id, $targetChapterId, $row);
                $createdEntries[] = [
                    'question_id' => $question->id,
                    'score' => $row['score'],
                ];
            }

            $existingEntries = [];
            if ($mode === 'append') {
                $existingRows = $exam->examQuestions()->orderBy('order')->get();
                foreach ($existingRows as $item) {
                    $existingEntries[] = [
                        'question_id' => $item->question_id,
                        'score' => (float) $item->score,
                    ];
                }
            }

            $combined = array_merge($existingEntries, $createdEntries);
            $totalCount = count($combined);
            $defaultScore = $totalCount > 0 ? round(10 / $totalCount, 2) : 1.00;

            $syncPayload = [];
            foreach ($combined as $index => $entry) {
                $syncPayload[$entry['question_id']] = [
                    'score' => $entry['score'] !== null ? (float) $entry['score'] : $defaultScore,
                    'order' => $index + 1,
                ];
            }

            $exam->questions()->sync($syncPayload);
            $exam->update(['total_questions' => count($syncPayload)]);

            return [
                'imported_count' => count($createdEntries),
                'exam' => $this->examService->getDetail($exam->fresh()),
            ];
        });
    }

    /**
     * Đọc, nhận diện cột tự động và kiểm tra dữ liệu từng dòng từ file Excel.
     *
     * @return array<int, array{
     *     content: string,
     *     options: array{A: string, B: string, C: string, D: string},
     *     correct: string,
     *     difficulty: string,
     *     score: float|null,
     *     explanation: string|null
     * }>
     */
    public function parseExcelRows(UploadedFile $file): array
    {
        try {
            $spreadsheet = IOFactory::load($file->getRealPath());
        } catch (Throwable) {
            throw ValidationException::withMessages([
                'file' => ['Không thể đọc file Excel. Vui lòng kiểm tra file không bị hỏng hoặc mật khẩu bảo vệ.'],
            ]);
        }

        $sheet = $this->resolveQuestionWorksheet($spreadsheet);
        $rows = $sheet->toArray(null, true, true, true);

        [$headerRowIndex, $columnMap] = $this->detectHeaderRow($rows);

        if ($headerRowIndex === null || $columnMap === null) {
            throw ValidationException::withMessages([
                'file' => [
                    'File sai biểu mẫu quy định: không tìm thấy dòng tiêu đề chuẩn gồm các cột "Nội dung câu hỏi", "Đáp án A", "Đáp án B", "Đáp án C", "Đáp án D", "Đáp án đúng". Vui lòng tải file Excel mẫu mới nhất.',
                ],
            ]);
        }

        $parsed = [];
        $errors = [];

        foreach ($rows as $rowNumber => $row) {
            if ((int) $rowNumber <= $headerRowIndex) {
                continue;
            }

            $content = $this->cleanCellValue($row[$columnMap['content']] ?? null);
            $optA = $this->cleanCellValue($row[$columnMap['a']] ?? null);
            $optB = $this->cleanCellValue($row[$columnMap['b']] ?? null);
            $optC = $this->cleanCellValue($row[$columnMap['c']] ?? null);
            $optD = $this->cleanCellValue($row[$columnMap['d']] ?? null);
            $correctRaw = $this->cleanCellValue($row[$columnMap['correct']] ?? null);
            $difficultyRaw = isset($columnMap['difficulty']) ? $this->cleanCellValue($row[$columnMap['difficulty']] ?? null) : '';
            $scoreRaw = isset($columnMap['score']) ? $this->cleanCellValue($row[$columnMap['score']] ?? null) : '';
            $explanationRaw = isset($columnMap['explanation']) ? $this->cleanCellValue($row[$columnMap['explanation']] ?? null) : '';

            // Bỏ qua dòng hoàn toàn trống
            if (
                $content === ''
                && $optA === ''
                && $optB === ''
                && $optC === ''
                && $optD === ''
                && $correctRaw === ''
                && $explanationRaw === ''
            ) {
                continue;
            }

            $rowErrors = [];

            if ($content === '') {
                $rowErrors[] = 'thiếu Nội dung câu hỏi';
            }

            if ($optA === '' || $optB === '' || $optC === '' || $optD === '') {
                $rowErrors[] = 'phải nhập đủ cả 4 đáp án A, B, C, D';
            }

            $correct = strtoupper($correctRaw);
            if (! in_array($correct, ['A', 'B', 'C', 'D'], true)) {
                $rowErrors[] = "Đáp án đúng phải là A, B, C hoặc D (hiện tại: '{$correctRaw}')";
            }

            $difficulty = $this->normalizeDifficulty($difficultyRaw);
            if ($difficulty === null) {
                $rowErrors[] = "Mức độ không hợp lệ ('{$difficultyRaw}'). Chấp nhận: Dễ, Trung bình, Khó";
            }

            $score = null;
            if ($scoreRaw !== '') {
                $normalizedScore = str_replace(',', '.', $scoreRaw);
                if (! is_numeric($normalizedScore) || (float) $normalizedScore <= 0 || (float) $normalizedScore > 100) {
                    $rowErrors[] = "Điểm câu phải là số dương từ 0.05 đến 100 (hiện tại: '{$scoreRaw}')";
                } else {
                    $score = round((float) $normalizedScore, 2);
                }
            }

            if ($rowErrors !== []) {
                $errors[] = "Dòng {$rowNumber}: ".implode('; ', $rowErrors).'.';
                if (count($errors) >= 30) {
                    break;
                }

                continue;
            }

            $parsed[] = [
                'content' => $this->sanitizeContent($content),
                'options' => [
                    'A' => $this->sanitizeContent($optA),
                    'B' => $this->sanitizeContent($optB),
                    'C' => $this->sanitizeContent($optC),
                    'D' => $this->sanitizeContent($optD),
                ],
                'correct' => $correct,
                'difficulty' => $difficulty,
                'score' => $score,
                'explanation' => $explanationRaw !== '' ? $this->sanitizeContent($explanationRaw) : null,
            ];
        }

        if ($errors !== []) {
            throw ValidationException::withMessages([
                'file' => $errors,
            ]);
        }

        if ($parsed === []) {
            throw ValidationException::withMessages([
                'file' => ['File Excel không có dòng câu hỏi hợp lệ nào để nhập.'],
            ]);
        }

        return $parsed;
    }

    /**
     * @param  array{
     *     content: string,
     *     options: array{A: string, B: string, C: string, D: string},
     *     correct: string,
     *     difficulty: string,
     *     score: float|null,
     *     explanation: string|null
     * }  $row
     */
    private function createQuestionFromRow(User $actor, int $subjectId, ?int $chapterId, array $row): Question
    {
        $question = Question::create([
            'subject_id' => $subjectId,
            'chapter_id' => $chapterId,
            'content' => $row['content'],
            'type' => 'single_choice',
            'difficulty' => $row['difficulty'],
            'explanation' => $row['explanation'],
            'status' => 'active',
            'created_by' => $actor->id,
        ]);

        $order = 1;
        foreach (['A', 'B', 'C', 'D'] as $letter) {
            $question->answers()->create([
                'content' => $row['options'][$letter],
                'is_correct' => $row['correct'] === $letter,
                'order' => $order,
            ]);
            $order++;
        }

        return $question;
    }

    private function resolveQuestionWorksheet(Spreadsheet $spreadsheet): Worksheet
    {
        foreach (['DanhSachCauHoi', 'CauHoi'] as $preferredName) {
            $sheet = $spreadsheet->getSheetByName($preferredName);
            if ($sheet !== null) {
                return $sheet;
            }
        }

        return $spreadsheet->getSheet(0);
    }

    /**
     * Tìm dòng tiêu đề (trong 10 dòng đầu) và ánh xạ vị trí cột tương ứng.
     *
     * @param  array<int|string, array<string, mixed>>  $rows
     * @return array{0: int|null, 1: array<string, string>|null}
     */
    private function detectHeaderRow(array $rows): array
    {
        $checked = 0;

        foreach ($rows as $rowNumber => $row) {
            $checked++;
            if ($checked > 10) {
                break;
            }

            $map = [];

            foreach ($row as $colKey => $cellValue) {
                $normalized = $this->normalizeHeader((string) ($cellValue ?? ''));
                if ($normalized === '') {
                    continue;
                }

                if (! isset($map['content']) && (str_contains($normalized, 'noi dung') || str_contains($normalized, 'cau hoi'))) {
                    $map['content'] = (string) $colKey;
                } elseif (! isset($map['a']) && (str_contains($normalized, 'dap an a') || $normalized === 'a')) {
                    $map['a'] = (string) $colKey;
                } elseif (! isset($map['b']) && (str_contains($normalized, 'dap an b') || $normalized === 'b')) {
                    $map['b'] = (string) $colKey;
                } elseif (! isset($map['c']) && (str_contains($normalized, 'dap an c') || $normalized === 'c')) {
                    $map['c'] = (string) $colKey;
                } elseif (! isset($map['d']) && (str_contains($normalized, 'dap an d') || $normalized === 'd')) {
                    $map['d'] = (string) $colKey;
                } elseif (! isset($map['correct']) && (str_contains($normalized, 'dap an dung') || str_contains($normalized, 'correct'))) {
                    $map['correct'] = (string) $colKey;
                } elseif (! isset($map['difficulty']) && (str_contains($normalized, 'muc do') || str_contains($normalized, 'do kho') || str_contains($normalized, 'difficulty'))) {
                    $map['difficulty'] = (string) $colKey;
                } elseif (! isset($map['score']) && (str_contains($normalized, 'diem') || str_contains($normalized, 'score'))) {
                    $map['score'] = (string) $colKey;
                } elseif (! isset($map['explanation']) && (str_contains($normalized, 'giai thich') || str_contains($normalized, 'loi giai') || str_contains($normalized, 'explanation'))) {
                    $map['explanation'] = (string) $colKey;
                }
            }

            $requiredKeys = ['content', 'a', 'b', 'c', 'd', 'correct'];
            $hasAllRequired = true;
            foreach ($requiredKeys as $req) {
                if (! isset($map[$req])) {
                    $hasAllRequired = false;
                    break;
                }
            }

            if ($hasAllRequired) {
                return [(int) $rowNumber, $map];
            }
        }

        return [null, null];
    }

    private function normalizeHeader(string $value): string
    {
        $ascii = Str::ascii(mb_strtolower(trim($value)));
        $cleaned = preg_replace('/[^a-z0-9\s]/', ' ', $ascii) ?? '';

        return trim((string) preg_replace('/\s+/', ' ', $cleaned));
    }

    private function normalizeDifficulty(string $value): ?string
    {
        if ($value === '') {
            return QuestionDifficulty::Medium->value;
        }

        $normalized = $this->normalizeHeader($value);

        return match ($normalized) {
            'easy', 'de', 'nhan biet' => QuestionDifficulty::Easy->value,
            'medium', 'trung binh', 'tb', 'thong hieu' => QuestionDifficulty::Medium->value,
            'hard', 'kho', 'van dung', 'van dung cao' => QuestionDifficulty::Hard->value,
            default => null,
        };
    }

    private function cleanCellValue(mixed $value): string
    {
        if ($value === null) {
            return '';
        }

        return trim((string) $value);
    }

    private function sanitizeContent(string $value): string
    {
        $sanitized = preg_replace('#<\s*(script|iframe|style|object|embed)\b[^>]*>.*?<\s*/\s*\1\s*>#is', '', $value) ?? $value;
        $sanitized = preg_replace('#\s+on[a-z]+\s*=\s*("[^"]*"|\'[^\']*\'|[^\s>]+)#i', '', $sanitized) ?? $sanitized;
        $sanitized = preg_replace('#javascript\s*:#i', '', $sanitized) ?? $sanitized;

        return trim($sanitized);
    }

    private function assertChapterBelongsToSubject(?int $chapterId, int $subjectId): void
    {
        if ($chapterId === null) {
            return;
        }

        $belongs = Chapter::query()
            ->where('id', $chapterId)
            ->where('subject_id', $subjectId)
            ->exists();

        if (! $belongs) {
            throw ValidationException::withMessages([
                'chapter_id' => ['Chương đã chọn không thuộc môn học này.'],
            ]);
        }
    }
}
