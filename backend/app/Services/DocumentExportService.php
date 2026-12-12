<?php

namespace App\Services;

use App\Enums\ExamResultStatus;
use App\Enums\QuestionDifficulty;
use App\Enums\ViolationType;
use App\Models\Exam;
use App\Models\ExamSession;
use App\Models\Question;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpWord\IOFactory as WordIOFactory;
use PhpOffice\PhpWord\PhpWord;
use PhpOffice\PhpWord\SimpleType\Jc;

class DocumentExportService extends BaseService
{
    private const XLSX_MIME = 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet';

    private const DOCX_MIME = 'application/vnd.openxmlformats-officedocument.wordprocessingml.document';

    /**
     * Xuất Ngân hàng câu hỏi ra file Excel (.xlsx) theo đúng khung chuẩn (có thể tái nhập).
     *
     * @param  array<string, mixed>  $filters
     * @return array{path: string, filename: string, mime: string}
     */
    public function exportQuestionBankExcel(User $actor, array $filters = []): array
    {
        $search = trim((string) ($filters['search'] ?? ''));

        $questions = Question::query()
            ->visibleTo($actor)
            ->with(['subject:id,code,name', 'chapter:id,subject_id,name', 'answers'])
            ->when(
                $this->isAdmin($actor) && isset($filters['created_by']) && $filters['created_by'] !== '',
                fn ($q) => $q->where('created_by', (int) $filters['created_by'])
            )
            ->when(isset($filters['subject_id']) && $filters['subject_id'] !== '', fn ($q) => $q->where('subject_id', (int) $filters['subject_id']))
            ->when(isset($filters['chapter_id']) && $filters['chapter_id'] !== '', fn ($q) => $q->where('chapter_id', (int) $filters['chapter_id']))
            ->when(isset($filters['difficulty']) && $filters['difficulty'] !== '', fn ($q) => $q->where('difficulty', (string) $filters['difficulty']))
            ->when($search !== '', fn ($q) => $q->whereLike('content', "%{$search}%"))
            ->orderBy('subject_id')
            ->orderBy('chapter_id')
            ->orderBy('id')
            ->get();

        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('CauHoi');

        $sheet->mergeCells('A1:K1');
        $sheet->setCellValue('A1', 'DANH SÁCH NGÂN HÀNG CÂU HỎI TRẮC NGHIỆM');
        $this->styleBannerRow($sheet, 'A1:K1', '0051D5');
        $sheet->getRowDimension(1)->setRowHeight(28);

        $sheet->mergeCells('A2:K2');
        $sheet->setCellValue(
            'A2',
            'Tổng số câu hỏi: '.$questions->count().' • Ngày xuất: '.now()->format('d/m/Y H:i').' • Định dạng chuẩn hỗ trợ nhập ngược lại hệ thống.'
        );
        $this->styleSubBannerRow($sheet, 'A2:K2');
        $sheet->getRowDimension(2)->setRowHeight(22);

        $headers = [
            'A' => 'STT',
            'B' => 'Nội dung câu hỏi (*)',
            'C' => 'Đáp án A (*)',
            'D' => 'Đáp án B (*)',
            'E' => 'Đáp án C (*)',
            'F' => 'Đáp án D (*)',
            'G' => 'Đáp án đúng (*)',
            'H' => 'Mức độ (*)',
            'I' => 'Giải thích',
            'J' => 'Môn học',
            'K' => 'Chương',
        ];

        foreach ($headers as $col => $label) {
            $sheet->setCellValue("{$col}3", $label);
        }
        $this->styleHeaderRow($sheet, 'A3:K3');
        $sheet->getRowDimension(3)->setRowHeight(25);

        $rowIndex = 4;
        foreach ($questions as $idx => $question) {
            $answers = $question->answers->sortBy('order')->values();
            $letters = ['A', 'B', 'C', 'D'];
            $optionTexts = ['A' => '', 'B' => '', 'C' => '', 'D' => ''];
            $correctLetter = '';

            foreach ($letters as $pos => $letter) {
                $ans = $answers->get($pos);
                $optionTexts[$letter] = (string) ($ans?->content ?? '');
                if ($ans?->is_correct) {
                    $correctLetter = $letter;
                }
            }

            $sheet->setCellValue("A{$rowIndex}", $idx + 1);
            $sheet->setCellValue("B{$rowIndex}", (string) $question->content);
            $sheet->setCellValue("C{$rowIndex}", $optionTexts['A']);
            $sheet->setCellValue("D{$rowIndex}", $optionTexts['B']);
            $sheet->setCellValue("E{$rowIndex}", $optionTexts['C']);
            $sheet->setCellValue("F{$rowIndex}", $optionTexts['D']);
            $sheet->setCellValue("G{$rowIndex}", $correctLetter);
            $sheet->setCellValue("H{$rowIndex}", $this->difficultyLabel((string) $question->difficulty));
            $sheet->setCellValue("I{$rowIndex}", (string) ($question->explanation ?? ''));
            $sheet->setCellValue("J{$rowIndex}", (string) ($question->subject?->name ?? ''));
            $sheet->setCellValue("K{$rowIndex}", (string) ($question->chapter?->name ?? 'Chưa phân chương'));

            $this->styleDataRow($sheet, "A{$rowIndex}:K{$rowIndex}", ['A', 'G', 'H']);
            $rowIndex++;
        }

        $widths = [
            'A' => 7, 'B' => 44, 'C' => 24, 'D' => 24, 'E' => 24, 'F' => 24,
            'G' => 15, 'H' => 15, 'I' => 34, 'J' => 24, 'K' => 24,
        ];
        foreach ($widths as $col => $width) {
            $sheet->getColumnDimension($col)->setWidth($width);
        }
        $sheet->freezePane('A4');

        $tempPath = $this->createTempPath('xlsx');
        (new Xlsx($spreadsheet))->save($tempPath);

        $filename = 'Ngan_Hang_Cau_Hoi_'.now()->format('Ymd_His').'.xlsx';

        return [
            'path' => $tempPath,
            'filename' => $filename,
            'mime' => self::XLSX_MIME,
        ];
    }

    /**
     * Xuất Đề thi ra Word (.docx) — hỗ trợ xuất 1 đề hoặc nhiều mã đề xáo trộn (101, 102, 103...) kèm bảng đáp án.
     *
     * @param  array<string, mixed>  $options
     * @return array{path: string, filename: string, mime: string}
     */
    public function exportExamWord(Exam $exam, array $options = []): array
    {
        $exam->load(['subject:id,code,name', 'chapter:id,name', 'questions.answers']);

        if ($exam->questions->isEmpty()) {
            throw ValidationException::withMessages([
                'exam' => ['Đề thi chưa có câu hỏi nào để xuất file Word.'],
            ]);
        }

        $variantCount = max(1, min(10, (int) ($options['variant_count'] ?? 1)));
        $shuffleQuestions = array_key_exists('shuffle_questions', $options)
            ? filter_var($options['shuffle_questions'], FILTER_VALIDATE_BOOLEAN)
            : ($variantCount > 1);
        $shuffleAnswers = array_key_exists('shuffle_answers', $options)
            ? filter_var($options['shuffle_answers'], FILTER_VALIDATE_BOOLEAN)
            : ($variantCount > 1);
        $includeAnswerKey = array_key_exists('include_answer_key', $options)
            ? filter_var($options['include_answer_key'], FILTER_VALIDATE_BOOLEAN)
            : true;

        $variants = $this->buildExamVariants($exam, $variantCount, $shuffleQuestions, $shuffleAnswers);

        $phpWord = new PhpWord;
        $phpWord->setDefaultFontName('Times New Roman');
        $phpWord->setDefaultFontSize(12);

        $sectionStyle = [
            'marginTop' => 900,
            'marginBottom' => 900,
            'marginLeft' => 1100,
            'marginRight' => 1000,
        ];

        $subjectName = $exam->subject?->name ?? 'Môn học';

        foreach ($variants as $vIndex => $variant) {
            $section = $phpWord->addSection($sectionStyle);

            // Header 2 cột chuẩn đề thi đại học
            $headerTable = $section->addTable([
                'borderSize' => 0,
                'borderColor' => 'FFFFFF',
                'cellMargin' => 60,
            ]);
            $headerTable->addRow();

            $leftCell = $headerTable->addCell(4500);
            $leftCell->addText('TRƯỜNG ĐẠI HỌC / ĐƠN VỊ ĐÀO TẠO', ['bold' => true, 'size' => 11], ['alignment' => Jc::CENTER, 'spaceAfter' => 30]);
            $leftCell->addText('ĐỀ THI CHÍNH THỨC', ['bold' => true, 'size' => 11, 'underline' => 'single'], ['alignment' => Jc::CENTER]);

            $rightCell = $headerTable->addCell(5000);
            $rightCell->addText(mb_strtoupper((string) $exam->title), ['bold' => true, 'size' => 11.5, 'color' => '0051D5'], ['alignment' => Jc::CENTER, 'spaceAfter' => 30]);
            $rightCell->addText("Môn thi: {$subjectName}", ['bold' => true, 'size' => 11], ['alignment' => Jc::CENTER, 'spaceAfter' => 20]);
            $rightCell->addText("Thời gian làm bài: {$exam->duration} phút  |  Mã đề: {$variant['code']}", ['bold' => true, 'size' => 10.5], ['alignment' => Jc::CENTER]);

            $section->addTextBreak(1);
            $section->addText(
                'Họ và tên thí sinh: .........................................................   MSSV: ..............................   Lớp: ...................',
                ['size' => 11],
                ['spaceAfter' => 100]
            );

            if ($exam->description) {
                $section->addText(
                    'Hướng dẫn: '.trim((string) $exam->description),
                    ['italic' => true, 'size' => 10.5, 'color' => '334155'],
                    ['spaceAfter' => 120]
                );
            }

            foreach ($variant['questions'] as $qIdx => $qItem) {
                $qNum = $qIdx + 1;
                $qRun = $section->addTextRun(['spaceBefore' => 60, 'spaceAfter' => 30]);
                $qRun->addText("Câu {$qNum}: ", ['bold' => true]);
                $qRun->addText($qItem['content']);

                foreach (['A', 'B', 'C', 'D'] as $letter) {
                    $optRun = $section->addTextRun(['indentation' => ['left' => 360], 'spaceAfter' => 20]);
                    $optRun->addText("{$letter}. ", ['bold' => true]);
                    $optRun->addText($qItem['options'][$letter]);
                }
            }

            $section->addText(
                '--- HẾT ---',
                ['bold' => true, 'italic' => true, 'size' => 11],
                ['alignment' => Jc::CENTER, 'spaceBefore' => 180]
            );

            if ($vIndex < count($variants) - 1) {
                // Mỗi mã đề sang 1 section mới -> tự động sang trang mới sạch sẽ
            }
        }

        // Trang bảng đáp án tổng hợp cuối file
        if ($includeAnswerKey) {
            $answerSection = $phpWord->addSection($sectionStyle);
            $answerSection->addText(
                'BẢNG ĐÁP ÁN TỔNG HỢP - '.mb_strtoupper((string) $exam->title),
                ['bold' => true, 'size' => 13, 'color' => '0051D5'],
                ['alignment' => Jc::CENTER, 'spaceAfter' => 80]
            );
            $answerSection->addText(
                "Môn: {$subjectName} • Tổng số câu: ".$exam->questions->count().' • Số mã đề: '.count($variants),
                ['italic' => true, 'size' => 10.5, 'color' => '475569'],
                ['alignment' => Jc::CENTER, 'spaceAfter' => 160]
            );

            $table = $answerSection->addTable([
                'borderSize' => 6,
                'borderColor' => 'CBD5E1',
                'cellMargin' => 80,
            ]);

            // Dòng tiêu đề bảng đáp án
            $table->addRow();
            $table->addCell(1400, ['bgColor' => '1E293B'])->addText('Câu', ['bold' => true, 'color' => 'FFFFFF', 'size' => 10.5], ['alignment' => Jc::CENTER]);
            $colWidth = max(1100, (int) floor(8100 / max(1, count($variants))));
            foreach ($variants as $variant) {
                $table->addCell($colWidth, ['bgColor' => '1E293B'])->addText(
                    "Mã đề {$variant['code']}",
                    ['bold' => true, 'color' => 'FFFFFF', 'size' => 10.5],
                    ['alignment' => Jc::CENTER]
                );
            }

            $totalQuestions = count($variants[0]['questions']);
            for ($qIdx = 0; $qIdx < $totalQuestions; $qIdx++) {
                $table->addRow();
                $bg = $qIdx % 2 === 1 ? 'F8FAFC' : 'FFFFFF';
                $table->addCell(1400, ['bgColor' => $bg])->addText('Câu '.($qIdx + 1), ['bold' => true, 'size' => 10.5], ['alignment' => Jc::CENTER]);
                foreach ($variants as $variant) {
                    $ansLetter = $variant['questions'][$qIdx]['correct'] ?? '';
                    $table->addCell($colWidth, ['bgColor' => $bg])->addText(
                        $ansLetter,
                        ['bold' => true, 'color' => '059669', 'size' => 10.5],
                        ['alignment' => Jc::CENTER]
                    );
                }
            }
        }

        $tempPath = $this->createTempPath('docx');
        WordIOFactory::createWriter($phpWord, 'Word2007')->save($tempPath);

        $slug = Str::slug((string) ($exam->code ?: $exam->title), '_');
        $suffix = $variantCount > 1 ? "_{$variantCount}_MaDe" : '';
        $filename = "De_Thi_{$slug}{$suffix}.docx";

        return [
            'path' => $tempPath,
            'filename' => $filename,
            'mime' => self::DOCX_MIME,
        ];
    }

    /**
     * Xuất Đề thi ra Excel (.xlsx) — hỗ trợ 1 đề hoặc nhiều sheet theo từng mã đề (MaDe_101, MaDe_102...).
     *
     * @param  array<string, mixed>  $options
     * @return array{path: string, filename: string, mime: string}
     */
    public function exportExamExcel(Exam $exam, array $options = []): array
    {
        $exam->load(['subject:id,code,name', 'chapter:id,name', 'questions.answers']);

        if ($exam->questions->isEmpty()) {
            throw ValidationException::withMessages([
                'exam' => ['Đề thi chưa có câu hỏi nào để xuất file Excel.'],
            ]);
        }

        $variantCount = max(1, min(10, (int) ($options['variant_count'] ?? 1)));
        $shuffleQuestions = array_key_exists('shuffle_questions', $options)
            ? filter_var($options['shuffle_questions'], FILTER_VALIDATE_BOOLEAN)
            : ($variantCount > 1);
        $shuffleAnswers = array_key_exists('shuffle_answers', $options)
            ? filter_var($options['shuffle_answers'], FILTER_VALIDATE_BOOLEAN)
            : ($variantCount > 1);

        $variants = $this->buildExamVariants($exam, $variantCount, $shuffleQuestions, $shuffleAnswers);

        $spreadsheet = new Spreadsheet;

        // Sheet 1..N: Danh sách câu hỏi từng mã đề
        foreach ($variants as $vIndex => $variant) {
            $sheet = $vIndex === 0 ? $spreadsheet->getActiveSheet() : $spreadsheet->createSheet();
            $sheetTitle = $variantCount === 1 ? 'DanhSachCauHoi' : 'MaDe_'.$variant['code'];
            $sheet->setTitle(mb_substr($sheetTitle, 0, 31));

            $sheet->mergeCells('A1:J1');
            $sheet->setCellValue('A1', mb_strtoupper((string) $exam->title)." - MÃ ĐỀ {$variant['code']}");
            $this->styleBannerRow($sheet, 'A1:J1', '0051D5');
            $sheet->getRowDimension(1)->setRowHeight(28);

            $sheet->mergeCells('A2:J2');
            $sheet->setCellValue(
                'A2',
                'Môn: '.($exam->subject?->name ?? '')." • Thời gian: {$exam->duration} phút • Điểm đạt: {$exam->pass_score} • Tổng câu: ".count($variant['questions'])
            );
            $this->styleSubBannerRow($sheet, 'A2:J2');
            $sheet->getRowDimension(2)->setRowHeight(22);

            $headers = [
                'A' => 'STT',
                'B' => 'Nội dung câu hỏi (*)',
                'C' => 'Đáp án A (*)',
                'D' => 'Đáp án B (*)',
                'E' => 'Đáp án C (*)',
                'F' => 'Đáp án D (*)',
                'G' => 'Đáp án đúng (*)',
                'H' => 'Mức độ (*)',
                'I' => 'Điểm câu',
                'J' => 'Giải thích',
            ];
            foreach ($headers as $col => $label) {
                $sheet->setCellValue("{$col}3", $label);
            }
            $this->styleHeaderRow($sheet, 'A3:J3');
            $sheet->getRowDimension(3)->setRowHeight(25);

            $rowIndex = 4;
            foreach ($variant['questions'] as $qIdx => $qItem) {
                $sheet->setCellValue("A{$rowIndex}", $qIdx + 1);
                $sheet->setCellValue("B{$rowIndex}", $qItem['content']);
                $sheet->setCellValue("C{$rowIndex}", $qItem['options']['A']);
                $sheet->setCellValue("D{$rowIndex}", $qItem['options']['B']);
                $sheet->setCellValue("E{$rowIndex}", $qItem['options']['C']);
                $sheet->setCellValue("F{$rowIndex}", $qItem['options']['D']);
                $sheet->setCellValue("G{$rowIndex}", $qItem['correct']);
                $sheet->setCellValue("H{$rowIndex}", $this->difficultyLabel($qItem['difficulty']));
                $sheet->setCellValue("I{$rowIndex}", $qItem['score']);
                $sheet->setCellValue("J{$rowIndex}", $qItem['explanation']);

                $this->styleDataRow($sheet, "A{$rowIndex}:J{$rowIndex}", ['A', 'G', 'H', 'I']);
                $rowIndex++;
            }

            $widths = [
                'A' => 7, 'B' => 44, 'C' => 24, 'D' => 24, 'E' => 24, 'F' => 24,
                'G' => 15, 'H' => 15, 'I' => 12, 'J' => 36,
            ];
            foreach ($widths as $col => $width) {
                $sheet->getColumnDimension($col)->setWidth($width);
            }
            $sheet->freezePane('A4');
        }

        // Sheet cuối: ThongTinDeThi
        $metaSheet = $spreadsheet->createSheet();
        $metaSheet->setTitle('ThongTinDeThi');
        $metaSheet->mergeCells('A1:B1');
        $metaSheet->setCellValue('A1', 'THÔNG TIN ĐỀ THI');
        $this->styleBannerRow($metaSheet, 'A1:B1', '1E293B');
        $metaSheet->getRowDimension(1)->setRowHeight(26);

        $metaRows = [
            ['Mã đề gốc', (string) ($exam->code ?? '')],
            ['Tên đề thi', (string) $exam->title],
            ['Môn học', (string) ($exam->subject?->name ?? '')],
            ['Chương / Thư mục', (string) ($exam->chapter?->name ?? 'Chung toàn môn')],
            ['Thời gian làm bài (phút)', $exam->duration],
            ['Điểm đạt (thang 10)', (float) $exam->pass_score],
            ['Tổng số câu hỏi', $exam->questions->count()],
            ['Số mã đề xuất', $variantCount],
            ['Ngày xuất', now()->format('d/m/Y H:i')],
        ];

        $r = 2;
        foreach ($metaRows as [$k, $v]) {
            $metaSheet->setCellValue("A{$r}", $k);
            $metaSheet->setCellValue("B{$r}", $v);
            $metaSheet->getStyle("A{$r}")->getFont()->setBold(true);
            $this->styleDataRow($metaSheet, "A{$r}:B{$r}", []);
            $r++;
        }
        $metaSheet->getColumnDimension('A')->setWidth(28);
        $metaSheet->getColumnDimension('B')->setWidth(48);

        $spreadsheet->setActiveSheetIndex(0);

        $tempPath = $this->createTempPath('xlsx');
        (new Xlsx($spreadsheet))->save($tempPath);

        $slug = Str::slug((string) ($exam->code ?: $exam->title), '_');
        $suffix = $variantCount > 1 ? "_{$variantCount}_MaDe" : '';
        $filename = "De_Thi_{$slug}{$suffix}.xlsx";

        return [
            'path' => $tempPath,
            'filename' => $filename,
            'mime' => self::XLSX_MIME,
        ];
    }

    /**
     * Xuất Báo cáo Kết quả Ca thi ra Excel (.xlsx) gồm 2 sheet:
     * - Sheet 1 (BangDiem): Điểm số, đúng/sai, thời gian làm, trạng thái nộp bài
     * - Sheet 2 (NhatKyViPham): Chi tiết vi phạm chống gian lận của thí sinh trong ca thi
     *
     * @return array{path: string, filename: string, mime: string}
     */
    public function exportSessionResultsExcel(User $actor, ExamSession $examSession): array
    {
        $examSession->load([
            'exam.subject',
            'results' => function ($query): void {
                $query->with(['user:id,name,email,student_code', 'violations'])
                    ->withCount([
                        'resultQuestions',
                        'studentAnswers as correct_answers_count' => function ($q): void {
                            $q->where('is_correct', true);
                        },
                    ]);
            },
        ]);

        if (! $this->isAdmin($actor)
            && $examSession->created_by !== $actor->id
            && $examSession->exam?->created_by !== $actor->id
        ) {
            throw new AuthorizationException('Bạn không có quyền xuất báo cáo kết quả của ca thi này.');
        }

        $results = $examSession->results
            ->sortByDesc(fn ($r) => (float) ($r->score ?? -1))
            ->values();

        $submittedScores = $results->filter(fn ($r) => $r->score !== null)->pluck('score')->map(fn ($s) => (float) $s);
        $avgScore = $submittedScores->isNotEmpty() ? round($submittedScores->avg(), 2) : 0.0;

        $spreadsheet = new Spreadsheet;

        // ===== SHEET 1: BẢNG ĐIỂM =====
        $scoreSheet = $spreadsheet->getActiveSheet();
        $scoreSheet->setTitle('BangDiem');

        $scoreSheet->mergeCells('A1:M1');
        $scoreSheet->setCellValue('A1', 'BẢNG ĐIỂM KẾT QUẢ CA THI - '.mb_strtoupper((string) ($examSession->title ?: $examSession->exam?->title ?? 'CA THI')));
        $this->styleBannerRow($scoreSheet, 'A1:M1', '0051D5');
        $scoreSheet->getRowDimension(1)->setRowHeight(28);

        $scoreSheet->mergeCells('A2:M2');
        $scoreSheet->setCellValue(
            'A2',
            'Môn thi: '.($examSession->exam?->subject?->name ?? '---')
            .' • Mã ca: '.($examSession->access_code ?? ('SES-'.$examSession->id))
            .' • Tổng thí sinh: '.$results->count()
            .' • Điểm TB: '.number_format($avgScore, 2)
            .' • Xuất lúc: '.now()->format('d/m/Y H:i')
        );
        $this->styleSubBannerRow($scoreSheet, 'A2:M2');
        $scoreSheet->getRowDimension(2)->setRowHeight(22);

        $scoreHeaders = [
            'A' => 'STT',
            'B' => 'MSSV',
            'C' => 'Họ và tên',
            'D' => 'Email',
            'E' => 'Điểm gốc',
            'F' => '% Trừ phạt',
            'G' => 'Điểm cuối',
            'H' => 'Số câu đúng',
            'I' => 'Tổng câu',
            'J' => 'Thời gian làm (phút)',
            'K' => 'Số vi phạm',
            'L' => 'Trạng thái',
            'M' => 'Thời điểm nộp bài',
        ];
        foreach ($scoreHeaders as $col => $label) {
            $scoreSheet->setCellValue("{$col}3", $label);
        }
        $this->styleHeaderRow($scoreSheet, 'A3:M3');
        $scoreSheet->getRowDimension(3)->setRowHeight(25);

        $rowIndex = 4;
        foreach ($results as $idx => $result) {
            $student = $result->user;
            $durationMinutes = null;
            if ($result->started_at && $result->submitted_at) {
                $durationMinutes = round(max(0, $result->started_at->diffInSeconds($result->submitted_at)) / 60, 1);
            }

            $totalQuestions = (int) ($result->result_questions_count ?: ($examSession->exam?->total_questions ?? 0));
            $violationCount = max((int) ($result->violation_count ?? 0), $result->violations->count());

            $scoreSheet->setCellValue("A{$rowIndex}", $idx + 1);
            $scoreSheet->setCellValue("B{$rowIndex}", (string) ($student?->student_code ?? ('SV-'.$result->user_id)));
            $scoreSheet->setCellValue("C{$rowIndex}", (string) ($student?->name ?? 'Thí sinh'));
            $scoreSheet->setCellValue("D{$rowIndex}", (string) ($student?->email ?? ''));
            $scoreSheet->setCellValue("E{$rowIndex}", $result->raw_score !== null ? (float) $result->raw_score : ($result->score !== null ? (float) $result->score : ''));
            $scoreSheet->setCellValue("F{$rowIndex}", (float) ($result->penalty_percent ?? 0));
            $scoreSheet->setCellValue("G{$rowIndex}", $result->score !== null ? (float) $result->score : '');
            $scoreSheet->setCellValue("H{$rowIndex}", (int) ($result->correct_answers_count ?? 0));
            $scoreSheet->setCellValue("I{$rowIndex}", $totalQuestions);
            $scoreSheet->setCellValue("J{$rowIndex}", $durationMinutes ?? '');
            $scoreSheet->setCellValue("K{$rowIndex}", $violationCount);
            $scoreSheet->setCellValue("L{$rowIndex}", $this->resultStatusLabel((string) $result->status));
            $scoreSheet->setCellValue("M{$rowIndex}", $result->submitted_at?->format('d/m/Y H:i:s') ?? 'Chưa nộp');

            $this->styleDataRow($scoreSheet, "A{$rowIndex}:M{$rowIndex}", ['A', 'B', 'E', 'F', 'G', 'H', 'I', 'J', 'K', 'L', 'M']);
            $rowIndex++;
        }

        if ($results->isEmpty()) {
            $scoreSheet->mergeCells('A4:M4');
            $scoreSheet->setCellValue('A4', 'Chưa có thí sinh nào tham gia ca thi này.');
            $this->styleDataRow($scoreSheet, 'A4:M4', ['A']);
        }

        $scoreWidths = [
            'A' => 7, 'B' => 16, 'C' => 26, 'D' => 28, 'E' => 12, 'F' => 12, 'G' => 12,
            'H' => 13, 'I' => 11, 'J' => 19, 'K' => 12, 'L' => 18, 'M' => 20,
        ];
        foreach ($scoreWidths as $col => $width) {
            $scoreSheet->getColumnDimension($col)->setWidth($width);
        }
        $scoreSheet->freezePane('A4');

        // ===== SHEET 2: NHẬT KÝ VI PHẠM CHỐNG GIAN LẬN =====
        $violationSheet = $spreadsheet->createSheet();
        $violationSheet->setTitle('NhatKyViPham');

        $violationSheet->mergeCells('A1:G1');
        $violationSheet->setCellValue('A1', 'NHẬT KÝ VI PHẠM CHỐNG GIAN LẬN TRONG CA THI');
        $this->styleBannerRow($violationSheet, 'A1:G1', 'B91C1C');
        $violationSheet->getRowDimension(1)->setRowHeight(28);

        $violationHeaders = [
            'A' => 'STT',
            'B' => 'MSSV',
            'C' => 'Họ và tên',
            'D' => 'Email',
            'E' => 'Loại vi phạm',
            'F' => 'Thời điểm ghi nhận',
            'G' => 'Mô tả / Ghi chú chi tiết',
        ];
        foreach ($violationHeaders as $col => $label) {
            $violationSheet->setCellValue("{$col}2", $label);
        }
        $this->styleHeaderRow($violationSheet, 'A2:G2');
        $violationSheet->getRowDimension(2)->setRowHeight(25);

        $vRow = 3;
        $vSeq = 1;
        foreach ($results as $result) {
            $student = $result->user;
            foreach ($result->violations->sortBy('occurred_at') as $violation) {
                $violationSheet->setCellValue("A{$vRow}", $vSeq);
                $violationSheet->setCellValue("B{$vRow}", (string) ($student?->student_code ?? ('SV-'.$result->user_id)));
                $violationSheet->setCellValue("C{$vRow}", (string) ($student?->name ?? 'Thí sinh'));
                $violationSheet->setCellValue("D{$vRow}", (string) ($student?->email ?? ''));
                $violationSheet->setCellValue("E{$vRow}", $this->violationTypeLabel((string) $violation->type));
                $violationSheet->setCellValue("F{$vRow}", $violation->occurred_at?->format('d/m/Y H:i:s') ?? $violation->created_at?->format('d/m/Y H:i:s') ?? '');
                $violationSheet->setCellValue("G{$vRow}", (string) ($violation->detail ?? ''));

                $this->styleDataRow($violationSheet, "A{$vRow}:G{$vRow}", ['A', 'B', 'E', 'F']);
                $vRow++;
                $vSeq++;
            }
        }

        if ($vSeq === 1) {
            $violationSheet->mergeCells('A3:G3');
            $violationSheet->setCellValue('A3', 'Không ghi nhận vi phạm chống gian lận nào trong ca thi này.');
            $this->styleDataRow($violationSheet, 'A3:G3', ['A']);
        }

        $vWidths = ['A' => 7, 'B' => 16, 'C' => 26, 'D' => 28, 'E' => 24, 'F' => 22, 'G' => 42];
        foreach ($vWidths as $col => $width) {
            $violationSheet->getColumnDimension($col)->setWidth($width);
        }
        $violationSheet->freezePane('A3');

        $spreadsheet->setActiveSheetIndex(0);

        $tempPath = $this->createTempPath('xlsx');
        (new Xlsx($spreadsheet))->save($tempPath);

        $slug = Str::slug((string) ($examSession->access_code ?: ('CaThi_'.$examSession->id)), '_');
        $filename = "Bang_Diem_{$slug}_".now()->format('Ymd_His').'.xlsx';

        return [
            'path' => $tempPath,
            'filename' => $filename,
            'mime' => self::XLSX_MIME,
        ];
    }

    /**
     * Tạo danh sách các mã đề (101, 102, 103...) với thứ tự câu & đáp án xáo trộn độc lập.
     *
     * @return array<int, array{
     *     code: string,
     *     questions: array<int, array{
     *         content: string,
     *         difficulty: string,
     *         score: float,
     *         explanation: string,
     *         options: array{A: string, B: string, C: string, D: string},
     *         correct: string
     *     }>
     * }>
     */
    private function buildExamVariants(
        Exam $exam,
        int $variantCount,
        bool $shuffleQuestions,
        bool $shuffleAnswers
    ): array {
        $baseQuestions = $exam->questions->values()->all();
        $variants = [];

        for ($i = 1; $i <= $variantCount; $i++) {
            $variantCode = $variantCount === 1
                ? (string) ($exam->code ?: '101')
                : (string) (100 + $i);

            $ordered = $baseQuestions;
            if ($shuffleQuestions && count($ordered) > 1) {
                shuffle($ordered);
            }

            $formattedQuestions = [];
            foreach ($ordered as $question) {
                $answers = $question->answers->sortBy('order')->values()->all();
                if ($shuffleAnswers && count($answers) > 1) {
                    shuffle($answers);
                }

                $letters = ['A', 'B', 'C', 'D'];
                $options = ['A' => '', 'B' => '', 'C' => '', 'D' => ''];
                $correctLetter = 'A';

                foreach ($letters as $idx => $letter) {
                    $ans = $answers[$idx] ?? null;
                    $options[$letter] = (string) ($ans?->content ?? '');
                    if ($ans?->is_correct) {
                        $correctLetter = $letter;
                    }
                }

                $formattedQuestions[] = [
                    'content' => (string) $question->content,
                    'difficulty' => (string) $question->difficulty,
                    'score' => (float) ($question->pivot?->score ?? 1.0),
                    'explanation' => (string) ($question->explanation ?? ''),
                    'options' => $options,
                    'correct' => $correctLetter,
                ];
            }

            $variants[] = [
                'code' => $variantCode,
                'questions' => $formattedQuestions,
            ];
        }

        return $variants;
    }

    private function createTempPath(string $extension): string
    {
        $base = tempnam(sys_get_temp_dir(), 'eduquiz_export_');
        $path = $base.'.'.$extension;
        @unlink($base);

        return $path;
    }

    private function difficultyLabel(string $value): string
    {
        return match ($value) {
            QuestionDifficulty::Easy->value => 'Dễ',
            QuestionDifficulty::Hard->value => 'Khó',
            default => 'Trung bình',
        };
    }

    private function resultStatusLabel(string $value): string
    {
        return match ($value) {
            ExamResultStatus::InProgress->value => 'Đang làm bài',
            ExamResultStatus::Submitted->value => 'Đã nộp bài',
            ExamResultStatus::AutoSubmitted->value => 'Tự động nộp bài',
            ExamResultStatus::Graded->value => 'Đã chấm điểm',
            ExamResultStatus::Disqualified->value => 'Đình chỉ thi',
            default => $value,
        };
    }

    private function violationTypeLabel(string $value): string
    {
        return match ($value) {
            ViolationType::TabSwitch->value => 'Chuyển tab / cửa sổ',
            ViolationType::ExitFullscreen->value => 'Thoát toàn màn hình',
            ViolationType::CopyPaste->value => 'Sao chép / dán nội dung',
            ViolationType::ScreenshotAttempt->value => 'Chụp màn hình / Phím tắt cấm',
            ViolationType::WindowBlur->value => 'Mất tiêu điểm màn hình thi',
            ViolationType::DevtoolsOpen->value => 'Mở công cụ nhà phát triển',
            ViolationType::IpChanged->value => 'Thay đổi địa chỉ IP',
            ViolationType::TeacherWarning->value => 'Cảnh báo từ giám thị',
            default => $value,
        };
    }

    private function styleBannerRow(Worksheet $sheet, string $range, string $bgRgb): void
    {
        $sheet->getStyle($range)->applyFromArray([
            'font' => ['bold' => true, 'size' => 12.5, 'color' => ['rgb' => 'FFFFFF'], 'name' => 'Arial'],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => $bgRgb]],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
        ]);
    }

    private function styleSubBannerRow(Worksheet $sheet, string $range): void
    {
        $sheet->getStyle($range)->applyFromArray([
            'font' => ['italic' => true, 'size' => 10, 'color' => ['rgb' => '1E3A8A'], 'name' => 'Arial'],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'EFF4FF']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_LEFT, 'vertical' => Alignment::VERTICAL_CENTER],
        ]);
    }

    private function styleHeaderRow(Worksheet $sheet, string $range): void
    {
        $sheet->getStyle($range)->applyFromArray([
            'font' => ['bold' => true, 'size' => 10.5, 'color' => ['rgb' => 'FFFFFF'], 'name' => 'Arial'],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '1E293B']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER, 'wrapText' => true],
            'borders' => [
                'allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => '334155']],
            ],
        ]);
    }

    /**
     * @param  array<int, string>  $centeredCols
     */
    private function styleDataRow(Worksheet $sheet, string $range, array $centeredCols): void
    {
        $sheet->getStyle($range)->applyFromArray([
            'font' => ['size' => 10, 'name' => 'Arial'],
            'alignment' => ['vertical' => Alignment::VERTICAL_TOP, 'wrapText' => true],
            'borders' => [
                'allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'CBD5E1']],
            ],
        ]);

        if (preg_match('/^[A-Z]+(\d+):/', $range, $m)) {
            $rowNum = $m[1];
            foreach ($centeredCols as $col) {
                $sheet->getStyle("{$col}{$rowNum}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            }
        }
    }
}
