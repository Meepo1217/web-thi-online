<?php

namespace Tests\Feature\Teacher;

use App\Enums\ExamStatus;
use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\Chapter;
use App\Models\Exam;
use App\Models\Question;
use App\Models\Subject;
use App\Models\User;
use App\Services\TemplateDocumentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Laravel\Sanctum\Sanctum;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

class ExcelImportTest extends TestCase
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

    public function test_teacher_can_import_questions_from_standard_excel_template(): void
    {
        $teacher = $this->actingAsTeacher();
        $subject = Subject::create(['code' => 'DB101', 'name' => 'Cơ sở dữ liệu']);
        $chapter = Chapter::create(['subject_id' => $subject->id, 'name' => 'Chương 1', 'order' => 1]);

        $template = app(TemplateDocumentService::class)->ensureTemplateFile('questions', 'xlsx', true);
        $uploadedFile = new UploadedFile(
            $template['path'],
            'Mau_Ngan_Hang_Cau_Hoi.xlsx',
            $template['mime'],
            null,
            true
        );

        $response = $this->post('/api/v1/teacher/questions/import-excel', [
            'file' => $uploadedFile,
            'subject_id' => $subject->id,
            'chapter_id' => $chapter->id,
            'mode' => 'append',
        ], ['Accept' => 'application/json']);

        $response->assertCreated()
            ->assertJsonPath('data.imported_count', 3)
            ->assertJsonPath('data.replaced_count', 0);

        $this->assertDatabaseCount('questions', 3);
        $this->assertDatabaseCount('answers', 12);

        $difficulties = Question::query()
            ->where('created_by', $teacher->id)
            ->where('chapter_id', $chapter->id)
            ->orderBy('id')
            ->pluck('difficulty')
            ->all();

        $this->assertSame(['easy', 'medium', 'hard'], $difficulties);

        // Chế độ replace xóa 3 câu cũ chưa dùng và nhập 3 câu mới
        $uploadedFileReplace = new UploadedFile(
            $template['path'],
            'Mau_Ngan_Hang_Cau_Hoi.xlsx',
            $template['mime'],
            null,
            true
        );

        $replaceResponse = $this->post('/api/v1/teacher/questions/import-excel', [
            'file' => $uploadedFileReplace,
            'subject_id' => $subject->id,
            'chapter_id' => $chapter->id,
            'mode' => 'replace',
        ], ['Accept' => 'application/json']);

        $replaceResponse->assertCreated()
            ->assertJsonPath('data.imported_count', 3)
            ->assertJsonPath('data.replaced_count', 3);

        $this->assertDatabaseCount('questions', 3);
    }

    public function test_teacher_can_import_excel_directly_into_exam(): void
    {
        $teacher = $this->actingAsTeacher();
        $subject = Subject::create(['code' => 'DB102', 'name' => 'Hệ quản trị CSDL']);
        $chapter = Chapter::create(['subject_id' => $subject->id, 'name' => 'Chương 2', 'order' => 1]);

        $exam = Exam::create([
            'subject_id' => $subject->id,
            'chapter_id' => $chapter->id,
            'code' => 'EX-IMP-01',
            'title' => 'Đề kiểm tra thử',
            'duration' => 45,
            'total_questions' => 0,
            'pass_score' => 5.0,
            'status' => ExamStatus::Draft->value,
            'created_by' => $teacher->id,
        ]);

        $template = app(TemplateDocumentService::class)->ensureTemplateFile('exam', 'xlsx', true);
        $uploadedFile = new UploadedFile(
            $template['path'],
            'Mau_De_Thi.xlsx',
            $template['mime'],
            null,
            true
        );

        $response = $this->post("/api/v1/teacher/exams/{$exam->id}/import-excel", [
            'file' => $uploadedFile,
            'mode' => 'append',
        ], ['Accept' => 'application/json']);

        $response->assertCreated()
            ->assertJsonPath('data.imported_count', 3)
            ->assertJsonPath('data.exam.total_questions', 3);

        $exam->refresh();
        $this->assertSame(3, $exam->total_questions);
        $this->assertCount(3, $exam->examQuestions);
        $this->assertSame([3.0, 3.5, 3.5], $exam->examQuestions->pluck('score')->map(fn ($v) => (float) $v)->all());
    }

    public function test_invalid_excel_rows_return_detailed_line_errors_and_rollback(): void
    {
        $this->actingAsTeacher();
        $subject = Subject::create(['code' => 'DB103', 'name' => 'Mạng máy tính']);

        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('CauHoi');
        $sheet->fromArray([
            ['STT', 'Nội dung câu hỏi (*)', 'Đáp án A (*)', 'Đáp án B (*)', 'Đáp án C (*)', 'Đáp án D (*)', 'Đáp án đúng (*)', 'Mức độ (*)', 'Giải thích'],
            [1, 'Câu hỏi hợp lệ?', 'A1', 'B1', 'C1', 'D1', 'A', 'Dễ', 'OK'],
            [2, 'Câu hỏi lỗi thiếu đáp án D và sai đáp án đúng', 'A2', 'B2', 'C2', '', 'Z', 'Siêu khó', ''],
        ]);

        $tempPath = tempnam(sys_get_temp_dir(), 'bad_excel_').'.xlsx';
        (new Xlsx($spreadsheet))->save($tempPath);

        try {
            $uploadedFile = new UploadedFile(
                $tempPath,
                'bad_questions.xlsx',
                'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                null,
                true
            );

            $response = $this->post('/api/v1/teacher/questions/import-excel', [
                'file' => $uploadedFile,
                'subject_id' => $subject->id,
            ], ['Accept' => 'application/json']);

            $response->assertUnprocessable()
                ->assertJsonValidationErrors(['file']);

            $errors = $response->json('errors.file');
            $this->assertStringContainsString('Dòng 3', $errors[0]);
            $this->assertDatabaseCount('questions', 0);
        } finally {
            @unlink($tempPath);
        }
    }

    public function test_other_teacher_cannot_import_excel_into_unowned_exam(): void
    {
        $owner = User::factory()->create([
            'role' => UserRole::Teacher->value,
            'status' => UserStatus::Active->value,
        ]);
        $otherTeacher = $this->actingAsTeacher();
        $this->assertNotSame($owner->id, $otherTeacher->id);

        $subject = Subject::create(['code' => 'DB104', 'name' => 'Lập trình Web']);
        $exam = Exam::create([
            'subject_id' => $subject->id,
            'code' => 'EX-OWN-01',
            'title' => 'Đề của giảng viên A',
            'duration' => 30,
            'total_questions' => 0,
            'pass_score' => 5.0,
            'status' => ExamStatus::Draft->value,
            'created_by' => $owner->id,
        ]);

        $template = app(TemplateDocumentService::class)->ensureTemplateFile('exam', 'xlsx', true);
        $uploadedFile = new UploadedFile(
            $template['path'],
            'Mau_De_Thi.xlsx',
            $template['mime'],
            null,
            true
        );

        $this->post("/api/v1/teacher/exams/{$exam->id}/import-excel", [
            'file' => $uploadedFile,
        ], ['Accept' => 'application/json'])
            ->assertForbidden();
    }

    public function test_non_excel_file_is_rejected(): void
    {
        $this->actingAsTeacher();
        $subject = Subject::create(['code' => 'DB105', 'name' => 'An toàn thông tin']);

        $fakeTxt = UploadedFile::fake()->createWithContent('not_excel.txt', 'hello world');

        $this->post('/api/v1/teacher/questions/import-excel', [
            'file' => $fakeTxt,
            'subject_id' => $subject->id,
        ], ['Accept' => 'application/json'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['file']);
    }
}
