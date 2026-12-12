<?php

namespace App\Services;

use Illuminate\Support\Facades\File;
use InvalidArgumentException;
use PhpOffice\PhpSpreadsheet\Cell\DataValidation;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpWord\Element\Section;
use PhpOffice\PhpWord\IOFactory as WordIOFactory;
use PhpOffice\PhpWord\PhpWord;
use PhpOffice\PhpWord\SimpleType\Jc;

class TemplateDocumentService extends BaseService
{
    public const TYPE_QUESTIONS = 'questions';

    public const TYPE_EXAM = 'exam';

    public const FORMAT_XLSX = 'xlsx';

    public const FORMAT_DOCX = 'docx';

    /**
     * @return array<string, array<string, array{filename: string, mime: string}>>
     */
    public function catalog(): array
    {
        return [
            self::TYPE_QUESTIONS => [
                self::FORMAT_XLSX => [
                    'filename' => 'Mau_Ngan_Hang_Cau_Hoi.xlsx',
                    'mime' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                ],
                self::FORMAT_DOCX => [
                    'filename' => 'Mau_Ngan_Hang_Cau_Hoi.docx',
                    'mime' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
                ],
            ],
            self::TYPE_EXAM => [
                self::FORMAT_XLSX => [
                    'filename' => 'Mau_De_Thi.xlsx',
                    'mime' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                ],
                self::FORMAT_DOCX => [
                    'filename' => 'Mau_De_Thi.docx',
                    'mime' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
                ],
            ],
        ];
    }

    public function supports(string $type, string $format): bool
    {
        return isset($this->catalog()[$type][$format]);
    }

    /**
     * @return array{path: string, filename: string, mime: string}
     */
    public function ensureTemplateFile(string $type, string $format, bool $forceRegenerate = false): array
    {
        $catalog = $this->catalog();

        if (! isset($catalog[$type][$format])) {
            throw new InvalidArgumentException("Khung mẫu không hợp lệ: {$type}.{$format}");
        }

        $meta = $catalog[$type][$format];
        $directory = storage_path('app/templates');
        File::ensureDirectoryExists($directory);

        $path = $directory.DIRECTORY_SEPARATOR.$meta['filename'];

        if ($forceRegenerate || ! File::exists($path)) {
            $this->buildTemplateFile($type, $format, $path);
        }

        return [
            'path' => $path,
            'filename' => $meta['filename'],
            'mime' => $meta['mime'],
        ];
    }

    /**
     * @return array<int, array{type: string, format: string, path: string, filename: string}>
     */
    public function generateAll(bool $forceRegenerate = true): array
    {
        $generated = [];

        foreach ($this->catalog() as $type => $formats) {
            foreach (array_keys($formats) as $format) {
                $info = $this->ensureTemplateFile($type, $format, $forceRegenerate);
                $generated[] = [
                    'type' => $type,
                    'format' => $format,
                    'path' => $info['path'],
                    'filename' => $info['filename'],
                ];
            }
        }

        return $generated;
    }

    private function buildTemplateFile(string $type, string $format, string $path): void
    {
        if ($type === self::TYPE_QUESTIONS && $format === self::FORMAT_XLSX) {
            $this->writeQuestionBankExcel($path);

            return;
        }

        if ($type === self::TYPE_QUESTIONS && $format === self::FORMAT_DOCX) {
            $this->writeQuestionBankWord($path);

            return;
        }

        if ($type === self::TYPE_EXAM && $format === self::FORMAT_XLSX) {
            $this->writeExamExcel($path);

            return;
        }

        if ($type === self::TYPE_EXAM && $format === self::FORMAT_DOCX) {
            $this->writeExamWord($path);
        }
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function sampleQuestions(): array
    {
        return [
            [
                'stt' => 1,
                'content' => 'Trong mô hình quan hệ, khóa chính (Primary Key) dùng để làm gì?',
                'a' => 'Cho phép lưu trùng lặp nhiều bản ghi giống nhau',
                'b' => 'Xác định duy nhất mỗi bản ghi trong bảng và không nhận giá trị NULL',
                'c' => 'Chỉ dùng để sắp xếp bảng theo thứ tự bảng chữ cái',
                'd' => 'Chỉ dùng để lưu dữ liệu văn bản dài',
                'correct' => 'B',
                'difficulty' => 'Dễ',
                'score' => 3.0,
                'explanation' => 'Khóa chính đảm bảo tính duy nhất (UNIQUE) và không rỗng (NOT NULL) cho từng dòng dữ liệu.',
            ],
            [
                'stt' => 2,
                'content' => 'Câu lệnh SQL nào dùng để lọc dữ liệu sau khi đã gom nhóm bằng GROUP BY?',
                'a' => 'WHERE',
                'b' => 'ORDER BY',
                'c' => 'HAVING',
                'd' => 'DISTINCT',
                'correct' => 'C',
                'difficulty' => 'Trung bình',
                'score' => 3.5,
                'explanation' => 'WHERE lọc từng dòng trước khi gom nhóm, còn HAVING lọc trên kết quả các nhóm sau GROUP BY.',
            ],
            [
                'stt' => 3,
                'content' => 'Một lược đồ quan hệ đạt dạng chuẩn 3NF khi đã đạt 2NF và thỏa mãn điều kiện nào sau đây?',
                'a' => 'Không tồn tại phụ thuộc hàm bắc cầu của thuộc tính không khóa vào khóa chính',
                'b' => 'Mọi thuộc tính đều phải là kiểu số nguyên',
                'c' => 'Bảng chỉ được phép có tối đa 3 cột dữ liệu',
                'd' => 'Không được phép có khóa ngoại tham chiếu đến bảng khác',
                'correct' => 'A',
                'difficulty' => 'Khó',
                'score' => 3.5,
                'explanation' => 'Dạng chuẩn 3NF loại bỏ phụ thuộc hàm bắc cầu từ khóa chính sang thuộc tính không khóa thông qua một thuộc tính không khóa khác.',
            ],
        ];
    }

    private function writeQuestionBankExcel(string $path): void
    {
        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('CauHoi');

        $this->populateQuestionSheet($sheet, false);

        $guideSheet = $spreadsheet->createSheet();
        $guideSheet->setTitle('HuongDan');
        $this->populateGuideSheet($guideSheet, false);

        $spreadsheet->setActiveSheetIndex(0);

        $writer = new Xlsx($spreadsheet);
        $writer->save($path);
    }

    private function writeExamExcel(string $path): void
    {
        $spreadsheet = new Spreadsheet;

        // Sheet 1: DanhSachCauHoi (mở mặc định để giảng viên nhập câu hỏi ngay)
        $questionSheet = $spreadsheet->getActiveSheet();
        $questionSheet->setTitle('DanhSachCauHoi');
        $this->populateQuestionSheet($questionSheet, true);

        // Sheet 2: ThongTinDeThi
        $infoSheet = $spreadsheet->createSheet();
        $infoSheet->setTitle('ThongTinDeThi');
        $this->populateExamMetaSheet($infoSheet);

        // Sheet 3: HuongDan
        $guideSheet = $spreadsheet->createSheet();
        $guideSheet->setTitle('HuongDan');
        $this->populateGuideSheet($guideSheet, true);

        $spreadsheet->setActiveSheetIndex(0);

        $writer = new Xlsx($spreadsheet);
        $writer->save($path);
    }

    private function populateQuestionSheet(Worksheet $sheet, bool $includeScore): void
    {
        $lastCol = $includeScore ? 'J' : 'I';

        // Dòng 1: Tiêu đề lớn
        $sheet->mergeCells("A1:{$lastCol}1");
        $sheet->setCellValue(
            'A1',
            $includeScore
                ? 'MẪU NHẬP ĐỀ THI TRẮC NGHIỆM (4 ĐÁP ÁN - CHỌN 1 ĐÁP ÁN ĐÚNG)'
                : 'MẪU NHẬP NGÂN HÀNG CÂU HỎI TRẮC NGHIỆM (4 ĐÁP ÁN - CHỌN 1 ĐÁP ÁN ĐÚNG)'
        );
        $sheet->getStyle("A1:{$lastCol}1")->applyFromArray([
            'font' => ['bold' => true, 'size' => 13, 'color' => ['rgb' => 'FFFFFF'], 'name' => 'Arial'],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '0051D5']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
        ]);
        $sheet->getRowDimension(1)->setRowHeight(30);

        // Dòng 2: Ghi chú nhanh
        $sheet->mergeCells("A2:{$lastCol}2");
        $sheet->setCellValue(
            'A2',
            $includeScore
                ? 'Lưu ý: Giữ nguyên dòng tiêu đề ở dòng 3. Xóa 3 dòng ví dụ mẫu bên dưới hoặc sửa trực tiếp. Cột Điểm câu có thể để trống để tự chia đều thang 10.'
                : 'Lưu ý: Giữ nguyên dòng tiêu đề ở dòng 3. Xóa 3 dòng ví dụ mẫu bên dưới hoặc sửa trực tiếp. Môn học & Chương sẽ chọn trực tiếp trên giao diện khi tải file lên.'
        );
        $sheet->getStyle("A2:{$lastCol}2")->applyFromArray([
            'font' => ['italic' => true, 'size' => 10, 'color' => ['rgb' => '1E3A8A'], 'name' => 'Arial'],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'EFF4FF']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_LEFT, 'vertical' => Alignment::VERTICAL_CENTER, 'wrapText' => true],
        ]);
        $sheet->getRowDimension(2)->setRowHeight(24);

        // Dòng 3: Header cột chuẩn
        $headers = [
            'A' => 'STT',
            'B' => 'Nội dung câu hỏi (*)',
            'C' => 'Đáp án A (*)',
            'D' => 'Đáp án B (*)',
            'E' => 'Đáp án C (*)',
            'F' => 'Đáp án D (*)',
            'G' => 'Đáp án đúng (*)',
            'H' => 'Mức độ (*)',
        ];

        if ($includeScore) {
            $headers['I'] = 'Điểm câu';
            $headers['J'] = 'Giải thích';
        } else {
            $headers['I'] = 'Giải thích';
        }

        foreach ($headers as $col => $label) {
            $sheet->setCellValue("{$col}3", $label);
        }

        $sheet->getStyle("A3:{$lastCol}3")->applyFromArray([
            'font' => ['bold' => true, 'size' => 10.5, 'color' => ['rgb' => 'FFFFFF'], 'name' => 'Arial'],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '1E293B']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER, 'wrapText' => true],
            'borders' => [
                'allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => '334155']],
            ],
        ]);
        $sheet->getRowDimension(3)->setRowHeight(26);

        // Dòng 4..6: 3 câu hỏi mẫu
        $rowIndex = 4;
        foreach ($this->sampleQuestions() as $sample) {
            $sheet->setCellValue("A{$rowIndex}", $sample['stt']);
            $sheet->setCellValue("B{$rowIndex}", $sample['content']);
            $sheet->setCellValue("C{$rowIndex}", $sample['a']);
            $sheet->setCellValue("D{$rowIndex}", $sample['b']);
            $sheet->setCellValue("E{$rowIndex}", $sample['c']);
            $sheet->setCellValue("F{$rowIndex}", $sample['d']);
            $sheet->setCellValue("G{$rowIndex}", $sample['correct']);
            $sheet->setCellValue("H{$rowIndex}", $sample['difficulty']);

            if ($includeScore) {
                $sheet->setCellValue("I{$rowIndex}", $sample['score']);
                $sheet->setCellValue("J{$rowIndex}", $sample['explanation']);
            } else {
                $sheet->setCellValue("I{$rowIndex}", $sample['explanation']);
            }

            $sheet->getStyle("A{$rowIndex}:{$lastCol}{$rowIndex}")->applyFromArray([
                'font' => ['size' => 10, 'name' => 'Arial'],
                'alignment' => ['vertical' => Alignment::VERTICAL_TOP, 'wrapText' => true],
                'borders' => [
                    'allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'CBD5E1']],
                ],
            ]);
            $sheet->getStyle("A{$rowIndex}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle("G{$rowIndex}:H{$rowIndex}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            if ($includeScore) {
                $sheet->getStyle("I{$rowIndex}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            }
            $sheet->getRowDimension($rowIndex)->setRowHeight(42);
            $rowIndex++;
        }

        // Dropdown chọn sẵn cho cột G (Đáp án đúng) và H (Mức độ) từ dòng 4 đến 200
        $this->applyListValidation($sheet, 'G4:G200', '"A,B,C,D"', 'Chọn đáp án đúng', 'Chỉ chọn 1 giá trị: A, B, C hoặc D');
        $this->applyListValidation($sheet, 'H4:H200', '"Dễ,Trung bình,Khó"', 'Chọn mức độ', 'Chọn: Dễ, Trung bình hoặc Khó (cũng hỗ trợ easy, medium, hard)');

        // Độ rộng cột chuẩn gọn gàng
        $widths = [
            'A' => 8,
            'B' => 44,
            'C' => 24,
            'D' => 24,
            'E' => 24,
            'F' => 24,
            'G' => 16,
            'H' => 16,
        ];

        if ($includeScore) {
            $widths['I'] = 13;
            $widths['J'] = 38;
        } else {
            $widths['I'] = 38;
        }

        foreach ($widths as $col => $width) {
            $sheet->getColumnDimension($col)->setWidth($width);
        }

        $sheet->freezePane('A4');
    }

    private function populateExamMetaSheet(Worksheet $sheet): void
    {
        $sheet->mergeCells('A1:B1');
        $sheet->setCellValue('A1', 'THÔNG TIN CHUNG ĐỀ THI (THAM KHẢO / TÙY CHỌN)');
        $sheet->getStyle('A1:B1')->applyFromArray([
            'font' => ['bold' => true, 'size' => 12, 'color' => ['rgb' => 'FFFFFF'], 'name' => 'Arial'],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '0051D5']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
        ]);
        $sheet->getRowDimension(1)->setRowHeight(28);

        $sheet->setCellValue('A2', 'Trường thông tin');
        $sheet->setCellValue('B2', 'Giá trị mẫu');
        $sheet->getStyle('A2:B2')->applyFromArray([
            'font' => ['bold' => true, 'size' => 10.5, 'color' => ['rgb' => 'FFFFFF'], 'name' => 'Arial'],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '1E293B']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
        ]);
        $sheet->getRowDimension(2)->setRowHeight(24);

        $rows = [
            ['Tên đề thi', 'Đề kiểm tra giữa kỳ Cơ sở dữ liệu'],
            ['Thời gian làm bài (phút)', 45],
            ['Điểm đạt (thang 10)', 5.0],
            ['Mô tả / Hướng dẫn thí sinh', 'Thí sinh làm bài trắc nghiệm chọn 1 trong 4 đáp án, không sử dụng tài liệu.'],
        ];

        $rowNum = 3;
        foreach ($rows as [$label, $value]) {
            $sheet->setCellValue("A{$rowNum}", $label);
            $sheet->setCellValue("B{$rowNum}", $value);
            $sheet->getStyle("A{$rowNum}")->getFont()->setBold(true);
            $sheet->getStyle("A{$rowNum}:B{$rowNum}")->applyFromArray([
                'font' => ['size' => 10, 'name' => 'Arial'],
                'alignment' => ['vertical' => Alignment::VERTICAL_CENTER, 'wrapText' => true],
                'borders' => [
                    'allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'CBD5E1']],
                ],
            ]);
            $sheet->getRowDimension($rowNum)->setRowHeight(24);
            $rowNum++;
        }

        $sheet->getColumnDimension('A')->setWidth(30);
        $sheet->getColumnDimension('B')->setWidth(56);
    }

    private function populateGuideSheet(Worksheet $sheet, bool $isExam): void
    {
        $sheet->mergeCells('A1:C1');
        $sheet->setCellValue('A1', 'HƯỚNG DẪN ĐIỀN BIỂU MẪU CHUẨN');
        $sheet->getStyle('A1:C1')->applyFromArray([
            'font' => ['bold' => true, 'size' => 12, 'color' => ['rgb' => 'FFFFFF'], 'name' => 'Arial'],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '069669']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
        ]);
        $sheet->getRowDimension(1)->setRowHeight(28);

        $sheet->setCellValue('A2', 'Cột');
        $sheet->setCellValue('B2', 'Bắt buộc');
        $sheet->setCellValue('C2', 'Quy định nhập liệu');
        $sheet->getStyle('A2:C2')->applyFromArray([
            'font' => ['bold' => true, 'size' => 10.5, 'color' => ['rgb' => 'FFFFFF'], 'name' => 'Arial'],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '1E293B']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
        ]);
        $sheet->getRowDimension(2)->setRowHeight(24);

        $rules = [
            ['STT', 'Không', 'Số thứ tự câu hỏi (1, 2, 3...). Hệ thống dùng để báo chính xác dòng bị lỗi nếu có.'],
            ['Nội dung câu hỏi (*)', 'Có', 'Nội dung đề bài của câu hỏi. Không được để trống.'],
            ['Đáp án A, B, C, D (*)', 'Có', 'Nhập đủ cả 4 phương án trắc nghiệm. Không để trống bất kỳ đáp án nào.'],
            ['Đáp án đúng (*)', 'Có', 'Chỉ nhập đúng 1 ký tự: A, B, C hoặc D (không phân biệt hoa/thường).'],
            ['Mức độ (*)', 'Có', 'Chọn: Dễ, Trung bình, Khó (hoặc easy, medium, hard). Mặc định Trung bình nếu bỏ trống.'],
        ];

        if ($isExam) {
            $rules[] = ['Điểm câu', 'Không', 'Nhập số thập phân (ví dụ 0.5, 1.0). Nếu để trống, hệ thống tự chia đều thang điểm 10.'];
        }

        $rules[] = ['Giải thích', 'Không', 'Lời giải hoặc ghi chú giải thích đáp án đúng (tùy chọn).'];
        $rules[] = ['Môn học & Chương', 'Trên web', 'Bạn KHÔNG cần gõ ID môn/chương trong Excel; hệ thống lấy theo Môn/Chương đang chọn khi tải file lên.'];

        $rowNum = 3;
        foreach ($rules as [$col, $req, $desc]) {
            $sheet->setCellValue("A{$rowNum}", $col);
            $sheet->setCellValue("B{$rowNum}", $req);
            $sheet->setCellValue("C{$rowNum}", $desc);
            $sheet->getStyle("A{$rowNum}")->getFont()->setBold(true);
            $sheet->getStyle("B{$rowNum}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle("A{$rowNum}:C{$rowNum}")->applyFromArray([
                'font' => ['size' => 10, 'name' => 'Arial'],
                'alignment' => ['vertical' => Alignment::VERTICAL_CENTER, 'wrapText' => true],
                'borders' => [
                    'allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'CBD5E1']],
                ],
            ]);
            $sheet->getRowDimension($rowNum)->setRowHeight(28);
            $rowNum++;
        }

        $sheet->getColumnDimension('A')->setWidth(24);
        $sheet->getColumnDimension('B')->setWidth(14);
        $sheet->getColumnDimension('C')->setWidth(72);
    }

    private function applyListValidation(
        Worksheet $sheet,
        string $cellRange,
        string $formula,
        string $title,
        string $prompt
    ): void {
        $validation = new DataValidation;
        $validation->setType(DataValidation::TYPE_LIST);
        $validation->setErrorStyle(DataValidation::STYLE_INFORMATION);
        $validation->setAllowBlank(true);
        $validation->setShowInputMessage(true);
        $validation->setShowErrorMessage(true);
        $validation->setShowDropDown(true);
        $validation->setPromptTitle($title);
        $validation->setPrompt($prompt);
        $validation->setErrorTitle('Giá trị chưa đúng chuẩn');
        $validation->setError($prompt);
        $validation->setFormula1($formula);

        $sheet->setDataValidation($cellRange, $validation);
    }

    private function writeQuestionBankWord(string $path): void
    {
        $phpWord = $this->createBaseWordDocument();
        $section = $phpWord->addSection([
            'marginTop' => 900,
            'marginBottom' => 900,
            'marginLeft' => 1100,
            'marginRight' => 1000,
        ]);

        $section->addText(
            'MẪU NHẬP NGÂN HÀNG CÂU HỎI TRẮC NGHIỆM (WORD)',
            ['bold' => true, 'size' => 14, 'color' => '0051D5'],
            ['alignment' => Jc::CENTER, 'spaceAfter' => 120]
        );

        $this->addWordSyntaxBox($section, false);

        $section->addText(
            'DANH SÁCH CÂU HỎI MẪU (BẠN CÓ THỂ SỬA TRỰC TIẾP BÊN DƯỚI)',
            ['bold' => true, 'size' => 11.5, 'color' => '1E293B'],
            ['spaceBefore' => 160, 'spaceAfter' => 120]
        );

        $this->appendWordSampleQuestions($section, false);

        $writer = WordIOFactory::createWriter($phpWord, 'Word2007');
        $writer->save($path);
    }

    private function writeExamWord(string $path): void
    {
        $phpWord = $this->createBaseWordDocument();
        $section = $phpWord->addSection([
            'marginTop' => 900,
            'marginBottom' => 900,
            'marginLeft' => 1100,
            'marginRight' => 1000,
        ]);

        // Bảng tiêu đề đề thi chuẩn 2 cột
        $headerTable = $section->addTable([
            'borderSize' => 0,
            'borderColor' => 'FFFFFF',
            'cellMargin' => 60,
        ]);
        $headerTable->addRow();

        $leftCell = $headerTable->addCell(4500);
        $leftCell->addText('TRƯỜNG ĐẠI HỌC / ĐƠN VỊ ĐÀO TẠO', ['bold' => true, 'size' => 11], ['alignment' => Jc::CENTER, 'spaceAfter' => 40]);
        $leftCell->addText('KHOA CÔNG NGHỆ THÔNG TIN', ['bold' => true, 'size' => 11, 'underline' => 'single'], ['alignment' => Jc::CENTER]);

        $rightCell = $headerTable->addCell(5000);
        $rightCell->addText('ĐỀ THI TRẮC NGHIỆM (MẪU CHUẨN)', ['bold' => true, 'size' => 12, 'color' => '0051D5'], ['alignment' => Jc::CENTER, 'spaceAfter' => 40]);
        $rightCell->addText('Môn thi: Cơ sở dữ liệu', ['bold' => true, 'size' => 11], ['alignment' => Jc::CENTER, 'spaceAfter' => 20]);
        $rightCell->addText('Thời gian làm bài: 45 phút  |  Mã đề: 101', ['italic' => true, 'size' => 10.5], ['alignment' => Jc::CENTER]);

        $section->addTextBreak(1);
        $this->addWordSyntaxBox($section, true);

        $section->addText(
            'NỘI DUNG CÂU HỎI ĐỀ THI',
            ['bold' => true, 'size' => 11.5, 'color' => '1E293B'],
            ['spaceBefore' => 160, 'spaceAfter' => 120]
        );

        $this->appendWordSampleQuestions($section, true);

        // Bảng đáp án tổng hợp cuối đề (tham khảo chuẩn xuất đề)
        $section->addText(
            'BẢNG ĐÁP ÁN THAM KHẢO (DÙNG ĐỂ ĐỐI CHIẾU)',
            ['bold' => true, 'size' => 11, 'color' => '0051D5'],
            ['spaceBefore' => 200, 'spaceAfter' => 80]
        );

        $ansTable = $section->addTable([
            'borderSize' => 6,
            'borderColor' => 'CBD5E1',
            'cellMargin' => 80,
        ]);
        $ansTable->addRow();
        foreach ($this->sampleQuestions() as $sample) {
            $ansTable->addCell(2200)->addText(
                "Câu {$sample['stt']}: {$sample['correct']}",
                ['bold' => true, 'size' => 11],
                ['alignment' => Jc::CENTER]
            );
        }

        $writer = WordIOFactory::createWriter($phpWord, 'Word2007');
        $writer->save($path);
    }

    private function createBaseWordDocument(): PhpWord
    {
        $phpWord = new PhpWord;
        $phpWord->setDefaultFontName('Times New Roman');
        $phpWord->setDefaultFontSize(12);

        return $phpWord;
    }

    private function addWordSyntaxBox(Section $section, bool $includeScore): void
    {
        $table = $section->addTable([
            'borderSize' => 6,
            'borderColor' => '93C5FD',
            'cellMargin' => 120,
        ]);
        $table->addRow();
        $cell = $table->addCell(9500, ['bgColor' => 'EFF4FF']);

        $cell->addText('QUY ƯỚC ĐỊNH DẠNG CHUẨN ĐỂ HỆ THỐNG TỰ ĐỘNG ĐỌC:', ['bold' => true, 'size' => 10.5, 'color' => '1E3A8A'], ['spaceAfter' => 60]);
        $cell->addText(
            $includeScore
                ? '1. Thẻ tùy chọn đặt ngay trước câu hỏi: [Mức độ: Dễ | Trung bình | Khó] [Điểm: 1.0]'
                : '1. Thẻ mức độ (tùy chọn) đặt ngay trước câu hỏi: [Mức độ: Dễ | Trung bình | Khó]',
            ['size' => 10.5],
            ['spaceAfter' => 30]
        );
        $cell->addText('2. Mỗi câu hỏi bắt đầu bằng "Câu 1:", "Câu 2:", ... và có đủ 4 dòng đáp án "A.", "B.", "C.", "D.".', ['size' => 10.5], ['spaceAfter' => 30]);
        $cell->addText('3. Đánh dấu đáp án đúng bằng dấu sao (*) ngay trước chữ cái (ví dụ: *B.) HOẶC thêm dòng "Đáp án: B" bên dưới.', ['size' => 10.5], ['spaceAfter' => 30]);
        $cell->addText('4. Dòng "Giải thích: ..." là tùy chọn, đặt ngay sau đáp án D (hoặc sau dòng Đáp án).', ['size' => 10.5]);
    }

    private function appendWordSampleQuestions(Section $section, bool $includeScore): void
    {
        foreach ($this->sampleQuestions() as $sample) {
            $metaTag = $includeScore
                ? "[Mức độ: {$sample['difficulty']}] [Điểm: {$sample['score']}]"
                : "[Mức độ: {$sample['difficulty']}]";

            $section->addText($metaTag, ['italic' => true, 'size' => 10.5, 'color' => '475569'], ['spaceBefore' => 100, 'spaceAfter' => 20]);

            $questionRun = $section->addTextRun(['spaceAfter' => 40]);
            $questionRun->addText("Câu {$sample['stt']}: ", ['bold' => true]);
            $questionRun->addText($sample['content']);

            $options = [
                'A' => $sample['a'],
                'B' => $sample['b'],
                'C' => $sample['c'],
                'D' => $sample['d'],
            ];

            foreach ($options as $letter => $text) {
                $isCorrect = $letter === $sample['correct'];
                $prefix = $isCorrect ? "*{$letter}. " : "{$letter}. ";
                $optionRun = $section->addTextRun(['indentation' => ['left' => 360], 'spaceAfter' => 20]);
                $optionRun->addText($prefix, ['bold' => $isCorrect, 'color' => $isCorrect ? '059669' : '000000']);
                $optionRun->addText($text);
            }

            $section->addText(
                "Giải thích: {$sample['explanation']}",
                ['italic' => true, 'size' => 11, 'color' => '334155'],
                ['indentation' => ['left' => 360], 'spaceAfter' => 100]
            );
        }
    }
}
