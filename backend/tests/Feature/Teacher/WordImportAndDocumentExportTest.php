<?php

namespace Tests\Feature\Teacher;

use App\Enums\ExamResultStatus;
use App\Enums\ExamSessionStatus;
use App\Enums\ExamStatus;
use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Enums\ViolationType;
use App\Models\Chapter;
use App\Models\Exam;
use App\Models\ExamResult;
use App\Models\ExamSession;
use App\Models\ExamViolation;
use App\Models\Question;
use App\Models\Subject;
use App\Models\User;
use App\Services\TemplateDocumentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Laravel\Sanctum\Sanctum;
use PhpOffice\PhpSpreadsheet\IOFactory as SpreadsheetIOFactory;
use PhpOffice\PhpWord\IOFactory as WordIOFactory;
use PhpOffice\PhpWord\PhpWord;
use Tests\TestCase;

class WordImportAndDocumentExportTest extends TestCase
{
    use RefreshDatabase;

    private function actingAsTeacher(): User
    {
        $teacher = User::factory()->create([
            'role' => UserRole::Teacher->value,
            'status' => UserStatus::Active->value,
        ]);

        Sanctum::actingAs($teacher);

        return $teacher;
    }

    public function test_teacher_can_import_questions_and_exam_from_standard_word_templates(): void
    {
        $teacher = $this->actingAsTeacher();
        $subject = Subject::create(['code' => 'WD101', 'name' => 'Cơ sở dữ liệu']);
        $chapter = Chapter::create(['subject_id' => $subject->id, 'name' => 'Chương 1', 'order' => 1]);

        $templateService = app(TemplateDocumentService::class);
        $qbTemplate = $templateService->ensureTemplateFile('questions', 'docx', true);

        $qbFile = new UploadedFile(
            $qbTemplate['path'],
            'Mau_Ngan_Hang_Cau_Hoi.docx',
            $qbTemplate['mime'],
            null,
            true
        );

        $this->post('/api/v1/teacher/questions/import-word', [
            'file' => $qbFile,
            'subject_id' => $subject->id,
            'chapter_id' => $chapter->id,
        ], ['Accept' => 'application/json'])
            ->assertCreated()
            ->assertJsonPath('data.imported_count', 3);

        $this->assertDatabaseCount('questions', 3);
        $this->assertDatabaseCount('answers', 12);

        $difficulties = Question::query()
            ->where('created_by', $teacher->id)
            ->orderBy('id')
            ->pluck('difficulty')
            ->all();
        $this->assertSame(['easy', 'medium', 'hard'], $difficulties);

        // Nhập trực tiếp từ file Word mẫu vào Đề thi
        $exam = Exam::create([
            'subject_id' => $subject->id,
            'chapter_id' => $chapter->id,
            'code' => 'EX-WD-01',
            'title' => 'Đề kiểm tra Word',
            'duration' => 45,
            'total_questions' => 0,
            'pass_score' => 5.0,
            'status' => ExamStatus::Draft->value,
            'created_by' => $teacher->id,
        ]);

        $examTemplate = $templateService->ensureTemplateFile('exam', 'docx', true);
        $examFile = new UploadedFile(
            $examTemplate['path'],
            'Mau_De_Thi.docx',
            $examTemplate['mime'],
            null,
            true
        );

        $this->post("/api/v1/teacher/exams/{$exam->id}/import-word", [
            'file' => $examFile,
        ], ['Accept' => 'application/json'])
            ->assertCreated()
            ->assertJsonPath('data.imported_count', 3)
            ->assertJsonPath('data.exam.total_questions', 3);

        $exam->refresh();
        $this->assertSame([3.0, 3.5, 3.5], $exam->examQuestions->pluck('score')->map(fn ($v) => (float) $v)->all());
    }

    public function test_invalid_word_document_returns_errors_and_rolls_back(): void
    {
        $this->actingAsTeacher();
        $subject = Subject::create(['code' => 'WD102', 'name' => 'Lập trình hướng đối tượng']);

        $phpWord = new PhpWord;
        $section = $phpWord->addSection();
        $section->addText('Câu 1: Câu hỏi thiếu đáp án D và chưa đánh dấu đáp án đúng');
        $section->addText('A. Phương án A');
        $section->addText('B. Phương án B');
        $section->addText('C. Phương án C');

        $tempPath = tempnam(sys_get_temp_dir(), 'bad_word_').'.docx';
        WordIOFactory::createWriter($phpWord, 'Word2007')->save($tempPath);

        try {
            $file = new UploadedFile(
                $tempPath,
                'bad.docx',
                'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
                null,
                true
            );

            $response = $this->post('/api/v1/teacher/questions/import-word', [
                'file' => $file,
                'subject_id' => $subject->id,
            ], ['Accept' => 'application/json']);

            $response->assertUnprocessable()
                ->assertJsonValidationErrors(['file']);
            $this->assertStringContainsString('Câu 1', $response->json('errors.file.0'));
            $this->assertDatabaseCount('questions', 0);
        } finally {
            @unlink($tempPath);
        }
    }

    public function test_teacher_can_export_question_bank_and_multi_variant_exam_word_and_excel(): void
    {
        $teacher = $this->actingAsTeacher();
        $otherTeacher = User::factory()->create([
            'role' => UserRole::Teacher->value,
            'status' => UserStatus::Active->value,
        ]);

        $subject = Subject::create(['code' => 'EXP101', 'name' => 'Cấu trúc dữ liệu']);
        $chapter = Chapter::create(['subject_id' => $subject->id, 'name' => 'Chương 1', 'order' => 1]);

        $exam = Exam::create([
            'subject_id' => $subject->id,
            'chapter_id' => $chapter->id,
            'code' => 'EX-EXP-01',
            'title' => 'Đề thi giữa kỳ CTDL',
            'duration' => 60,
            'total_questions' => 0,
            'pass_score' => 5.0,
            'status' => ExamStatus::Published->value,
            'created_by' => $teacher->id,
        ]);

        // Tạo 3 câu cho teacher hiện tại & 1 câu cho teacher khác (phải bị ẩn khi xuất ngân hàng)
        $syncPayload = [];
        for ($i = 1; $i <= 3; $i++) {
            $q = Question::create([
                'subject_id' => $subject->id,
                'chapter_id' => $chapter->id,
                'content' => "Câu hỏi của tôi số {$i}",
                'type' => 'single_choice',
                'difficulty' => 'easy',
                'status' => 'active',
                'created_by' => $teacher->id,
            ]);
            foreach (['A', 'B', 'C', 'D'] as $idx => $letter) {
                $q->answers()->create([
                    'content' => "Đáp án {$letter} câu {$i}",
                    'is_correct' => $idx === 1,
                    'order' => $idx + 1,
                ]);
            }
            $syncPayload[$q->id] = ['score' => 3.33, 'order' => $i];
        }
        $exam->questions()->sync($syncPayload);
        $exam->update(['total_questions' => 3]);

        $otherQ = Question::create([
            'subject_id' => $subject->id,
            'chapter_id' => $chapter->id,
            'content' => 'Câu hỏi của giảng viên khác',
            'type' => 'single_choice',
            'difficulty' => 'hard',
            'status' => 'active',
            'created_by' => $otherTeacher->id,
        ]);
        foreach (['A', 'B', 'C', 'D'] as $idx => $letter) {
            $otherQ->answers()->create(['content' => $letter, 'is_correct' => $idx === 0, 'order' => $idx + 1]);
        }

        // 1. Xuất Ngân hàng câu hỏi ra Excel -> chỉ chứa 3 câu của teacher hiện tại
        $qbResponse = $this->get("/api/v1/teacher/questions/export-excel?subject_id={$subject->id}");
        $qbResponse->assertOk();
        $qbPath = $qbResponse->baseResponse->getFile()->getPathname();
        $qbSpreadsheet = SpreadsheetIOFactory::load($qbPath);
        $this->assertSame('CauHoi', $qbSpreadsheet->getActiveSheet()->getTitle());
        $this->assertSame(6, $qbSpreadsheet->getActiveSheet()->getHighestRow()); // 3 header + 3 câu hỏi
        @unlink($qbPath);

        // 2. Xuất Đề thi ra Word với 3 mã đề (101, 102, 103) + 1 trang bảng đáp án = 4 sections
        $wordResponse = $this->get("/api/v1/teacher/exams/{$exam->id}/export-word?variant_count=3&shuffle_questions=1&shuffle_answers=1&include_answer_key=1");
        $wordResponse->assertOk();
        $wordPath = $wordResponse->baseResponse->getFile()->getPathname();
        $wordDoc = WordIOFactory::load($wordPath);
        $this->assertCount(4, $wordDoc->getSections());
        @unlink($wordPath);

        // 3. Xuất Đề thi ra Excel với 3 mã đề -> 4 sheets (MaDe_101, MaDe_102, MaDe_103, ThongTinDeThi)
        $excelResponse = $this->get("/api/v1/teacher/exams/{$exam->id}/export-excel?variant_count=3");
        $excelResponse->assertOk();
        $excelPath = $excelResponse->baseResponse->getFile()->getPathname();
        $examSpreadsheet = SpreadsheetIOFactory::load($excelPath);
        $this->assertSame(
            ['MaDe_101', 'MaDe_102', 'MaDe_103', 'ThongTinDeThi'],
            $examSpreadsheet->getSheetNames()
        );
        @unlink($excelPath);
    }

    public function test_teacher_can_export_session_results_excel_with_violations_sheet_and_scoping(): void
    {
        $teacher = $this->actingAsTeacher();
        $student = User::factory()->create([
            'role' => UserRole::Student->value,
            'status' => UserStatus::Active->value,
            'student_code' => 'SV2026001',
            'name' => 'Trần Văn Thi',
        ]);

        $subject = Subject::create(['code' => 'RES101', 'name' => 'Hệ điều hành']);
        $exam = Exam::create([
            'subject_id' => $subject->id,
            'code' => 'EX-RES-01',
            'title' => 'Đề thi cuối kỳ HĐH',
            'duration' => 60,
            'total_questions' => 10,
            'pass_score' => 5.0,
            'status' => ExamStatus::Published->value,
            'created_by' => $teacher->id,
        ]);

        $session = ExamSession::create([
            'exam_id' => $exam->id,
            'created_by' => $teacher->id,
            'title' => 'Ca thi sáng Thứ 2',
            'access_code' => 'HDH-CA01',
            'duration' => 60,
            'start_time' => now()->subHours(2),
            'end_time' => now()->subHour(),
            'status' => ExamSessionStatus::Ended->value,
        ]);

        $result = ExamResult::create([
            'exam_session_id' => $session->id,
            'exam_id' => $exam->id,
            'user_id' => $student->id,
            'attempt_number' => 1,
            'score' => 8.5,
            'status' => ExamResultStatus::Submitted->value,
            'started_at' => now()->subMinutes(100),
            'submitted_at' => now()->subMinutes(55),
            'violation_count' => 1,
        ]);

        ExamViolation::create([
            'exam_result_id' => $result->id,
            'type' => ViolationType::TabSwitch->value,
            'detail' => 'Chuyển sang tab khác trong 5 giây',
            'occurred_at' => now()->subMinutes(80),
        ]);

        $response = $this->get("/api/v1/teacher/results/sessions/{$session->id}/export-excel");
        $response->assertOk();

        $path = $response->baseResponse->getFile()->getPathname();
        $spreadsheet = SpreadsheetIOFactory::load($path);
        $this->assertSame(['BangDiem', 'NhatKyViPham'], $spreadsheet->getSheetNames());
        $this->assertSame('SV2026001', $spreadsheet->getSheetByName('BangDiem')->getCell('B4')->getValue());
        $this->assertSame('Chuyển tab / cửa sổ', $spreadsheet->getSheetByName('NhatKyViPham')->getCell('E3')->getValue());
        @unlink($path);

        // Giảng viên khác không được phép xuất bảng điểm ca thi này
        $otherTeacher = User::factory()->create([
            'role' => UserRole::Teacher->value,
            'status' => UserStatus::Active->value,
        ]);
        Sanctum::actingAs($otherTeacher);

        $this->getJson("/api/v1/teacher/results/sessions/{$session->id}/export-excel")
            ->assertForbidden();
    }
}
