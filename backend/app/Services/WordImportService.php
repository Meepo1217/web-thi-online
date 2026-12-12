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
use PhpOffice\PhpWord\Element\AbstractContainer;
use PhpOffice\PhpWord\Element\AbstractElement;
use PhpOffice\PhpWord\Element\ListItem;
use PhpOffice\PhpWord\Element\Table;
use PhpOffice\PhpWord\Element\Text;
use PhpOffice\PhpWord\Element\TextBreak;
use PhpOffice\PhpWord\Element\TextRun;
use PhpOffice\PhpWord\IOFactory;
use Throwable;

class WordImportService extends BaseService
{
    public function __construct(
        private readonly ExamService $examService
    ) {}

    /**
     * Nhập danh sách câu hỏi từ file Word (.docx) vào Ngân hàng câu hỏi.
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

        $parsedRows = $this->parseWordQuestions($file);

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
                            'Không thể thay thế toàn bộ vì một số câu hỏi hiện có đã được sử dụng trong đề thi hoặc bài làm.',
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
     * Nhập câu hỏi từ file Word (.docx) trực tiếp vào Đề thi.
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
                'exam' => ['Không thể nhập câu hỏi vì đề thi đã có thí sinh làm bài.'],
            ]);
        }

        $targetChapterId = $chapterId ?? $exam->chapter_id;
        $this->assertChapterBelongsToSubject($targetChapterId, $exam->subject_id);

        $parsedRows = $this->parseWordQuestions($file);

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
     * Đọc và tách câu hỏi từ file Word (.docx) theo khung chuẩn.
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
    public function parseWordQuestions(UploadedFile $file): array
    {
        try {
            $phpWord = IOFactory::load($file->getRealPath());
        } catch (Throwable) {
            throw ValidationException::withMessages([
                'file' => ['Không thể đọc file Word (.docx). Vui lòng kiểm tra file không bị hỏng hoặc mật khẩu bảo vệ.'],
            ]);
        }

        $lines = [];
        foreach ($phpWord->getSections() as $section) {
            foreach ($section->getElements() as $element) {
                if ($element instanceof Table) {
                    continue;
                }

                foreach ($this->extractParagraphLines($element) as $line) {
                    $trimmed = trim($line);
                    if ($trimmed !== '') {
                        $lines[] = $trimmed;
                    }
                }
            }
        }

        return $this->parseLinesIntoQuestions($lines);
    }

    /**
     * @return array<int, string>
     */
    private function extractParagraphLines(AbstractElement $element): array
    {
        if ($element instanceof Text) {
            return preg_split('/\R/u', (string) $element->getText()) ?: [];
        }

        if ($element instanceof TextBreak) {
            return [''];
        }

        if ($element instanceof TextRun) {
            $buffer = '';
            foreach ($element->getElements() as $child) {
                if ($child instanceof Text) {
                    $buffer .= $child->getText();
                } elseif ($child instanceof TextBreak) {
                    $buffer .= "\n";
                } elseif (method_exists($child, 'getText')) {
                    $buffer .= (string) $child->getText();
                }
            }

            return preg_split('/\R/u', $buffer) ?: [];
        }

        if ($element instanceof ListItem) {
            $textObject = $element->getTextObject();
            if ($textObject instanceof AbstractElement) {
                return $this->extractParagraphLines($textObject);
            }

            return [];
        }

        if ($element instanceof AbstractContainer) {
            $collected = [];
            foreach ($element->getElements() as $child) {
                if ($child instanceof Table) {
                    continue;
                }
                foreach ($this->extractParagraphLines($child) as $line) {
                    $collected[] = $line;
                }
            }

            return $collected;
        }

        if (method_exists($element, 'getText')) {
            return preg_split('/\R/u', (string) $element->getText()) ?: [];
        }

        return [];
    }

    /**
     * @param  array<int, string>  $lines
     * @return array<int, array{
     *     content: string,
     *     options: array{A: string, B: string, C: string, D: string},
     *     correct: string,
     *     difficulty: string,
     *     score: float|null,
     *     explanation: string|null
     * }>
     */
    private function parseLinesIntoQuestions(array $lines): array
    {
        $blocks = [];
        $current = null;
        $pendingMeta = ['difficulty_raw' => '', 'score_raw' => ''];
        $activeField = null; // 'content' | 'option' | 'explanation'
        $activeOptionLetter = null;

        foreach ($lines as $line) {
            // Dừng đọc khi gặp phần bảng đáp án tổng hợp ở cuối file
            if (preg_match('/^BẢNG\s+ĐÁP\s+ÁN/iu', $line)) {
                break;
            }

            // Dòng thẻ metadata: [Mức độ: Dễ] [Điểm: 3.0]
            if (preg_match('/^\[[^\]]+\]/u', $line) && (preg_match('/Mức\s*độ|Độ\s*khó|Điểm/iu', $line))) {
                if (preg_match('/\[\s*(?:Mức\s*độ|Độ\s*khó)\s*:\s*([^\]]+)\]/iu', $line, $m)) {
                    $pendingMeta['difficulty_raw'] = trim($m[1]);
                }
                if (preg_match('/\[\s*Điểm(?:\s*câu)?\s*:\s*([^\]]+)\]/iu', $line, $m)) {
                    $pendingMeta['score_raw'] = trim($m[1]);
                }

                continue;
            }

            // Bắt đầu câu hỏi mới: "Câu 1: ..." hoặc "Câu 1. ..." hoặc "Question 1: ..."
            if (preg_match('/^(?:Câu|Question)\s*(\d+)\s*[:.)]\s*(.*)$/iu', $line, $m)) {
                if ($current !== null) {
                    $blocks[] = $current;
                }

                $current = [
                    'label' => 'Câu '.$m[1],
                    'content' => trim($m[2]),
                    'options' => [],
                    'marked_correct' => [],
                    'explicit_correct' => null,
                    'difficulty_raw' => $pendingMeta['difficulty_raw'],
                    'score_raw' => $pendingMeta['score_raw'],
                    'explanation' => '',
                ];
                $pendingMeta = ['difficulty_raw' => '', 'score_raw' => ''];
                $activeField = 'content';
                $activeOptionLetter = null;

                continue;
            }

            if ($current === null) {
                continue;
            }

            // Dòng đáp án: "*B. Nội dung" hoặc "A. Nội dung" hoặc "A) Nội dung"
            if (preg_match('/^(\*)?\s*([A-Da-d])\s*[.)]\s*(.+)$/u', $line, $m)) {
                $isStarred = $m[1] === '*';
                $letter = strtoupper($m[2]);
                $text = trim($m[3]);

                $current['options'][$letter] = $text;
                if ($isStarred) {
                    $current['marked_correct'][] = $letter;
                }
                $activeField = 'option';
                $activeOptionLetter = $letter;

                continue;
            }

            // Dòng khai báo đáp án riêng: "Đáp án: B" hoặc "Đáp án đúng: B"
            if (preg_match('/^Đáp\s*án(?:\s*đúng)?\s*[:=]\s*([A-Da-d])\b/iu', $line, $m)) {
                $current['explicit_correct'] = strtoupper($m[1]);
                $activeField = null;
                $activeOptionLetter = null;

                continue;
            }

            // Dòng giải thích: "Giải thích: ..." hoặc "Lời giải: ..."
            if (preg_match('/^(?:Giải\s*thích|Lời\s*giải)\s*[:\-]\s*(.*)$/iu', $line, $m)) {
                $current['explanation'] = trim($m[1]);
                $activeField = 'explanation';
                $activeOptionLetter = null;

                continue;
            }

            // Nội dung xuống dòng tiếp nối của trường đang mở
            if ($activeField === 'content') {
                $current['content'] = trim($current['content']."\n".$line);
            } elseif ($activeField === 'option' && $activeOptionLetter !== null) {
                $current['options'][$activeOptionLetter] = trim($current['options'][$activeOptionLetter].' '.$line);
            } elseif ($activeField === 'explanation') {
                $current['explanation'] = trim($current['explanation']."\n".$line);
            }
        }

        if ($current !== null) {
            $blocks[] = $current;
        }

        if ($blocks === []) {
            throw ValidationException::withMessages([
                'file' => [
                    'Không tìm thấy câu hỏi nào đúng định dạng trong file Word. Mỗi câu cần bắt đầu bằng "Câu 1:", theo sau là 4 đáp án A., B., C., D. và đánh dấu * ở đáp án đúng.',
                ],
            ]);
        }

        $parsed = [];
        $errors = [];

        foreach ($blocks as $block) {
            $label = $block['label'];
            $blockErrors = [];

            if ($block['content'] === '') {
                $blockErrors[] = 'thiếu nội dung câu hỏi';
            }

            $missingOptions = [];
            foreach (['A', 'B', 'C', 'D'] as $letter) {
                if (! isset($block['options'][$letter]) || trim($block['options'][$letter]) === '') {
                    $missingOptions[] = $letter;
                }
            }
            if ($missingOptions !== []) {
                $blockErrors[] = 'thiếu đáp án '.implode(', ', $missingOptions);
            }

            $marked = array_values(array_unique($block['marked_correct']));
            $correct = null;

            if ($block['explicit_correct'] !== null) {
                $correct = $block['explicit_correct'];
            } elseif (count($marked) === 1) {
                $correct = $marked[0];
            } elseif (count($marked) > 1) {
                $blockErrors[] = 'đánh dấu nhiều hơn 1 đáp án đúng ('.implode(', ', $marked).')';
            } else {
                $blockErrors[] = 'chưa đánh dấu đáp án đúng (thêm * trước A/B/C/D hoặc ghi dòng "Đáp án: X")';
            }

            $difficulty = $this->normalizeDifficulty($block['difficulty_raw']);
            if ($difficulty === null) {
                $blockErrors[] = "Mức độ không hợp lệ ('{$block['difficulty_raw']}'). Chấp nhận: Dễ, Trung bình, Khó";
            }

            $score = null;
            if ($block['score_raw'] !== '') {
                $normalizedScore = str_replace(',', '.', $block['score_raw']);
                if (! is_numeric($normalizedScore) || (float) $normalizedScore <= 0 || (float) $normalizedScore > 100) {
                    $blockErrors[] = "Điểm câu không hợp lệ ('{$block['score_raw']}')";
                } else {
                    $score = round((float) $normalizedScore, 2);
                }
            }

            if ($blockErrors !== []) {
                $errors[] = "{$label}: ".implode('; ', $blockErrors).'.';
                if (count($errors) >= 30) {
                    break;
                }

                continue;
            }

            $parsed[] = [
                'content' => $this->sanitizeContent($block['content']),
                'options' => [
                    'A' => $this->sanitizeContent($block['options']['A']),
                    'B' => $this->sanitizeContent($block['options']['B']),
                    'C' => $this->sanitizeContent($block['options']['C']),
                    'D' => $this->sanitizeContent($block['options']['D']),
                ],
                'correct' => (string) $correct,
                'difficulty' => (string) $difficulty,
                'score' => $score,
                'explanation' => $block['explanation'] !== '' ? $this->sanitizeContent($block['explanation']) : null,
            ];
        }

        if ($errors !== []) {
            throw ValidationException::withMessages([
                'file' => $errors,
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

    private function normalizeDifficulty(string $value): ?string
    {
        if ($value === '') {
            return QuestionDifficulty::Medium->value;
        }

        $ascii = Str::ascii(mb_strtolower(trim($value)));
        $cleaned = trim((string) preg_replace('/\s+/', ' ', preg_replace('/[^a-z0-9\s]/', ' ', $ascii) ?? ''));

        return match ($cleaned) {
            'easy', 'de', 'nhan biet' => QuestionDifficulty::Easy->value,
            'medium', 'trung binh', 'tb', 'thong hieu' => QuestionDifficulty::Medium->value,
            'hard', 'kho', 'van dung', 'van dung cao' => QuestionDifficulty::Hard->value,
            default => null,
        };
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
