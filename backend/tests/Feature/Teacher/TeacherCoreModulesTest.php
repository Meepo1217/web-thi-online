<?php

namespace Tests\Feature\Teacher;

use App\Enums\ExamResultStatus;
use App\Enums\ExamSessionStatus;
use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\Answer;
use App\Models\Chapter;
use App\Models\Exam;
use App\Models\ExamResult;
use App\Models\ExamResultQuestion;
use App\Models\ExamSession;
use App\Models\ExamViolation;
use App\Models\Question;
use App\Models\StudentAnswer;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class TeacherCoreModulesTest extends TestCase
{
    use RefreshDatabase;

    private function actingAsTeacher(): User
    {
        $teacher = User::factory()->create([
            'role' => UserRole::Teacher->value,
            'status' => UserStatus::Active->value,
            'student_code' => null,
            'password' => '123456',
        ]);

        Sanctum::actingAs($teacher);

        return $teacher;
    }

    /**
     * @return array<int, array{content: string, is_correct: bool, order: int}>
     */
    private function fourValidAnswers(): array
    {
        return [
            ['content' => 'Dap an A', 'is_correct' => true, 'order' => 1],
            ['content' => 'Dap an B', 'is_correct' => false, 'order' => 2],
            ['content' => 'Dap an C', 'is_correct' => false, 'order' => 3],
            ['content' => 'Dap an D', 'is_correct' => false, 'order' => 4],
        ];
    }

    public function test_teacher_can_update_profile_and_change_password(): void
    {
        $teacher = $this->actingAsTeacher();

        $this->putJson('/api/v1/teacher/profile', [
            'name' => 'ThS. Tran Minh',
            'phone' => '0912345678',
            'gender' => 'male',
        ])->assertStatus(200)
            ->assertJsonPath('data.name', 'ThS. Tran Minh')
            ->assertJsonPath('data.phone', '0912345678');

        $this->putJson('/api/v1/teacher/password', [
            'current_password' => 'wrong-pass',
            'new_password' => 'newpass123',
            'new_password_confirmation' => 'newpass123',
        ])->assertStatus(422);

        $this->putJson('/api/v1/teacher/password', [
            'current_password' => '123456',
            'new_password' => 'newpass123',
            'new_password_confirmation' => 'newpass123',
        ])->assertStatus(200)
            ->assertJsonPath('success', true);

        $this->assertTrue(Hash::check('newpass123', $teacher->fresh()->password));
    }

    public function test_teacher_students_endpoint_is_strictly_read_only(): void
    {
        $teacher = $this->actingAsTeacher();
        $student = User::factory()->create([
            'name' => 'Nguyen Van Hoc',
            'role' => UserRole::Student->value,
            'status' => UserStatus::Active->value,
        ]);

        $this->getJson('/api/v1/teacher/students?search=Hoc')
            ->assertStatus(200)
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.id', $student->id);

        $this->getJson("/api/v1/teacher/students/{$student->id}")
            ->assertStatus(200)
            ->assertJsonPath('data.id', $student->id);

        $this->getJson("/api/v1/teacher/students/{$teacher->id}")
            ->assertStatus(404);

        $this->postJson('/api/v1/teacher/students', ['name' => 'Blocked'])->assertStatus(405);
        $this->putJson("/api/v1/teacher/students/{$student->id}", ['name' => 'Blocked'])->assertStatus(405);
        $this->deleteJson("/api/v1/teacher/students/{$student->id}")->assertStatus(405);
    }

    public function test_teacher_can_crud_single_choice_questions_with_strict_four_answers(): void
    {
        $this->actingAsTeacher();
        Storage::fake('public');

        $subject = Subject::create(['code' => 'WEB201', 'name' => 'Laravel API']);
        $chapter = Chapter::create(['subject_id' => $subject->id, 'name' => 'Chuong 1', 'order' => 1]);

        // Reject when not 4 answers
        $this->postJson('/api/v1/teacher/questions', [
            'subject_id' => $subject->id,
            'chapter_id' => $chapter->id,
            'content' => 'Cau hoi thieu dap an',
            'difficulty' => 'easy',
            'answers' => array_slice($this->fourValidAnswers(), 0, 3),
        ])->assertStatus(422);

        // Reject when 2 correct answers
        $twoCorrect = $this->fourValidAnswers();
        $twoCorrect[1]['is_correct'] = true;

        $this->postJson('/api/v1/teacher/questions', [
            'subject_id' => $subject->id,
            'chapter_id' => $chapter->id,
            'content' => 'Cau hoi 2 dap an dung',
            'difficulty' => 'easy',
            'answers' => $twoCorrect,
        ])->assertStatus(422);

        // Create valid question
        $created = $this->postJson('/api/v1/teacher/questions', [
            'subject_id' => $subject->id,
            'chapter_id' => $chapter->id,
            'content' => 'Laravel su dung ngon ngu nao?',
            'difficulty' => 'easy',
            'explanation' => 'Laravel viet bang PHP.',
            'answers' => $this->fourValidAnswers(),
        ])->assertStatus(201)
            ->assertJsonPath('data.type', 'single_choice')
            ->assertJsonCount(4, 'data.answers');

        $questionId = $created->json('data.id');

        // Upload image (minimal valid 1x1 PNG without requiring GD extension)
        $pngContent = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==');
        $this->postJson('/api/v1/teacher/questions/upload-image', [
            'image' => UploadedFile::fake()->createWithContent('diagram.png', $pngContent),
        ])->assertStatus(201)
            ->assertJsonStructure(['success', 'message', 'data' => ['path', 'url', 'markdown', 'original_name', 'size']]);

        // List & detail & update
        $this->getJson("/api/v1/teacher/questions?subject_id={$subject->id}&difficulty=easy")
            ->assertStatus(200)
            ->assertJsonPath('meta.total', 1);

        $this->getJson("/api/v1/teacher/questions/{$questionId}")
            ->assertStatus(200)
            ->assertJsonPath('data.id', $questionId);

        $this->putJson("/api/v1/teacher/questions/{$questionId}", [
            'content' => 'Laravel 13 su dung ngon ngu nao?',
            'difficulty' => 'medium',
            'answers' => $this->fourValidAnswers(),
        ])->assertStatus(200)
            ->assertJsonPath('data.difficulty', 'medium');

        // Batch delete
        $this->postJson('/api/v1/teacher/questions/batch-delete', [
            'ids' => [$questionId],
        ])->assertStatus(200)
            ->assertJsonPath('data.deleted_count', 1);
    }

    public function test_teacher_can_create_rich_text_math_question_and_manage_uploaded_image(): void
    {
        $this->actingAsTeacher();
        Storage::fake('public');

        $subject = Subject::create(['code' => 'MTH12', 'name' => 'Toan hoc 12']);
        $chapter = Chapter::create(['subject_id' => $subject->id, 'name' => 'Khao sat ham so', 'order' => 1]);
        $pngContent = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==');

        $richContent = implode("\n", [
            '**Cho hàm số** *f(x)* = x^{2} + x_{1} với a < b và ∀x ∈ ℝ, <u onclick="alert(1)">tìm nghiệm</u> ~~sai~~:',
            'Công thức: \\frac{-b \\pm \\sqrt{\\Delta}}{2a}',
            '| x | f(x) |',
            '|---|---|',
            '| 0 | 1 |',
            '```python',
            'print(1 < 2)',
            '```',
            '<script>alert("xss")</script>',
        ]);

        // Create question with multipart image_file and JSON answers
        $created = $this->post('/api/v1/teacher/questions', [
            'subject_id' => $subject->id,
            'chapter_id' => $chapter->id,
            'content' => $richContent,
            'difficulty' => 'hard',
            'explanation' => 'Dùng công thức \\frac{a}{b}<script>bad()</script>',
            'image_file' => UploadedFile::fake()->createWithContent('graph-1.png', $pngContent),
            'answers' => json_encode($this->fourValidAnswers()),
        ], ['Accept' => 'application/json']);

        $created->assertStatus(201);

        $questionId = $created->json('data.id');
        $savedContent = $created->json('data.content');
        $firstImagePath = $created->json('data.image');
        $firstImageUrl = $created->json('data.image_url');

        $this->assertStringContainsString('**Cho hàm số**', $savedContent);
        $this->assertStringContainsString('x^{2}', $savedContent);
        $this->assertStringContainsString('x_{1}', $savedContent);
        $this->assertStringContainsString('a < b', $savedContent);
        $this->assertStringContainsString('∀x ∈ ℝ', $savedContent);
        $this->assertStringContainsString('<u>tìm nghiệm</u>', $savedContent);
        $this->assertStringContainsString('\\frac{-b \\pm \\sqrt{\\Delta}}{2a}', $savedContent);
        $this->assertStringContainsString('| x | f(x) |', $savedContent);
        $this->assertStringContainsString('```python', $savedContent);
        $this->assertStringNotContainsString('<script>', $savedContent);
        $this->assertStringNotContainsString('onclick=', $savedContent);
        $this->assertSame('Dùng công thức \\frac{a}{b}', $created->json('data.explanation'));

        $this->assertNotNull($firstImagePath);
        $this->assertStringEndsWith('/storage/'.$firstImagePath, (string) $firstImageUrl);
        Storage::disk('public')->assertExists($firstImagePath);

        // Replace image with a new uploaded file
        $updated = $this->post("/api/v1/teacher/questions/{$questionId}", [
            '_method' => 'PUT',
            'image_file' => UploadedFile::fake()->createWithContent('graph-2.png', $pngContent),
        ], ['Accept' => 'application/json']);

        $updated->assertStatus(200);
        $secondImagePath = $updated->json('data.image');

        $this->assertNotSame($firstImagePath, $secondImagePath);
        Storage::disk('public')->assertMissing($firstImagePath);
        Storage::disk('public')->assertExists($secondImagePath);

        // Remove image explicitly
        $this->putJson("/api/v1/teacher/questions/{$questionId}", [
            'remove_image' => true,
        ])->assertStatus(200)
            ->assertJsonPath('data.image', null)
            ->assertJsonPath('data.image_url', null);

        Storage::disk('public')->assertMissing($secondImagePath);
    }

    public function test_teacher_can_manage_exams_criteria_and_auto_generate(): void
    {
        $teacher = $this->actingAsTeacher();
        $subject = Subject::create(['code' => 'DB201', 'name' => 'Co so du lieu']);
        $chapter = Chapter::create(['subject_id' => $subject->id, 'name' => 'Chuong 1', 'order' => 1]);

        $questions = [];
        for ($i = 1; $i <= 3; $i++) {
            $q = Question::create([
                'subject_id' => $subject->id,
                'chapter_id' => $chapter->id,
                'content' => "Cau hoi {$i}",
                'type' => 'single_choice',
                'difficulty' => 'easy',
                'created_by' => $teacher->id,
                'status' => 'active',
            ]);

            foreach ($this->fourValidAnswers() as $ans) {
                $q->answers()->create($ans);
            }

            $questions[] = $q;
        }

        // Create exam
        $examRes = $this->postJson('/api/v1/teacher/exams', [
            'subject_id' => $subject->id,
            'title' => 'De kiem tra 15 phut',
            'duration' => 15,
            'pass_score' => 5.0,
        ])->assertStatus(201);

        $examId = $examRes->json('data.id');

        // Cannot publish empty exam
        $this->patchJson("/api/v1/teacher/exams/{$examId}/status", [
            'status' => 'published',
        ])->assertStatus(422);

        // Sync fixed questions
        $this->putJson("/api/v1/teacher/exams/{$examId}/questions", [
            'questions' => [
                ['question_id' => $questions[0]->id, 'score' => 5.0, 'order' => 1],
                ['question_id' => $questions[1]->id, 'score' => 5.0, 'order' => 2],
            ],
        ])->assertStatus(200)
            ->assertJsonPath('data.total_questions', 2);

        // Now can publish
        $this->patchJson("/api/v1/teacher/exams/{$examId}/status", [
            'status' => 'published',
        ])->assertStatus(200)
            ->assertJsonPath('data.status', 'published');

        // Sync criteria failing when asking more than available
        $this->putJson("/api/v1/teacher/exams/{$examId}/criteria", [
            'criteria' => [
                ['chapter_id' => $chapter->id, 'difficulty' => 'easy', 'quantity' => 5, 'score_per_question' => 2.0],
            ],
        ])->assertStatus(422);

        // Auto-generate exam directly from Question Bank
        $this->postJson('/api/v1/teacher/exams/auto-generate', [
            'subject_id' => $subject->id,
            'title' => 'De tron tu dong 01',
            'duration' => 30,
            'criteria' => [
                ['chapter_id' => $chapter->id, 'difficulty' => 'easy', 'quantity' => 2, 'score_per_question' => 5.0],
            ],
        ])->assertStatus(201)
            ->assertJsonPath('data.total_questions', 2)
            ->assertJsonCount(2, 'data.questions')
            ->assertJsonCount(1, 'data.criteria');
    }

    public function test_teacher_can_view_results_and_dashboard_overview(): void
    {
        $teacher = $this->actingAsTeacher();
        $student = User::factory()->create(['role' => UserRole::Student->value, 'status' => UserStatus::Active->value]);

        $subject = Subject::create(['code' => 'ALG101', 'name' => 'Giai thuat']);
        $question = Question::create([
            'subject_id' => $subject->id,
            'content' => 'Do phuc tap cua binary search?',
            'type' => 'single_choice',
            'difficulty' => 'medium',
            'created_by' => $teacher->id,
            'status' => 'active',
        ]);
        $correctAnswer = Answer::create([
            'question_id' => $question->id,
            'content' => 'O(log n)',
            'is_correct' => true,
            'order' => 1,
        ]);

        $exam = Exam::create([
            'subject_id' => $subject->id,
            'code' => 'EX-ALG-01',
            'title' => 'Thi cuoi ky Giai thuat',
            'duration' => 45,
            'total_questions' => 1,
            'pass_score' => 5.00,
            'status' => 'published',
            'created_by' => $teacher->id,
        ]);

        $session = ExamSession::create([
            'exam_id' => $exam->id,
            'created_by' => $teacher->id,
            'title' => 'Ca 1 - Phong 301',
            'room' => 'P.301',
            'duration' => 45,
            'status' => ExamSessionStatus::Ended->value,
        ]);

        $result = ExamResult::create([
            'exam_session_id' => $session->id,
            'exam_id' => $exam->id,
            'user_id' => $student->id,
            'attempt_number' => 1,
            'score' => 10.00,
            'status' => ExamResultStatus::Submitted->value,
            'started_at' => now()->subMinutes(15),
            'submitted_at' => now(),
            'violation_count' => 1,
        ]);

        ExamResultQuestion::create([
            'exam_result_id' => $result->id,
            'question_id' => $question->id,
            'score' => 10.00,
            'order' => 1,
        ]);

        StudentAnswer::create([
            'exam_result_id' => $result->id,
            'question_id' => $question->id,
            'answer_id' => $correctAnswer->id,
            'is_correct' => true,
            'score_earned' => 10.00,
        ]);

        ExamViolation::create([
            'exam_result_id' => $result->id,
            'type' => 'tab_switch',
            'detail' => 'Roi khoi tab thi',
            'occurred_at' => now(),
        ]);

        $this->getJson('/api/v1/teacher/results/sessions')
            ->assertStatus(200)
            ->assertJsonPath('data.0.stats.submitted_count', 1)
            ->assertJsonPath('data.0.stats.pass_rate', 100);

        $this->getJson("/api/v1/teacher/results/sessions/{$session->id}")
            ->assertStatus(200)
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.violations_count', 1);

        $this->getJson("/api/v1/teacher/results/{$result->id}")
            ->assertStatus(200)
            ->assertJsonPath('data.summary.correct_count', 1)
            ->assertJsonPath('data.summary.passed', true)
            ->assertJsonCount(1, 'data.result.violations');

        $this->getJson('/api/v1/teacher/dashboard')
            ->assertStatus(200)
            ->assertJsonPath('data.kpi.subjects_count', 1)
            ->assertJsonPath('data.kpi.questions_count', 1)
            ->assertJsonPath('data.kpi.total_violations_count', 1)
            ->assertJsonPath('data.questions_by_difficulty.medium', 1);
    }

    public function test_teacher_only_sees_and_manages_own_data_while_admin_can_manage_all(): void
    {
        $teacherA = User::factory()->create([
            'role' => UserRole::Teacher->value,
            'status' => UserStatus::Active->value,
            'student_code' => null,
        ]);
        $teacherB = User::factory()->create([
            'role' => UserRole::Teacher->value,
            'status' => UserStatus::Active->value,
            'student_code' => null,
        ]);
        $admin = User::factory()->create([
            'role' => UserRole::Admin->value,
            'status' => UserStatus::Active->value,
            'student_code' => null,
        ]);
        $student = User::factory()->create([
            'role' => UserRole::Student->value,
            'status' => UserStatus::Active->value,
        ]);

        $subject = Subject::create(['code' => 'SEC101', 'name' => 'An toan thong tin']);
        $chapter = Chapter::create(['subject_id' => $subject->id, 'name' => 'Chuong 1', 'order' => 1]);

        $questionA = Question::create([
            'subject_id' => $subject->id,
            'chapter_id' => $chapter->id,
            'content' => 'Cau hoi cua Teacher A',
            'type' => 'single_choice',
            'difficulty' => 'easy',
            'created_by' => $teacherA->id,
            'status' => 'active',
        ]);
        $questionB = Question::create([
            'subject_id' => $subject->id,
            'chapter_id' => $chapter->id,
            'content' => 'Cau hoi cua Teacher B',
            'type' => 'single_choice',
            'difficulty' => 'medium',
            'created_by' => $teacherB->id,
            'status' => 'active',
        ]);

        foreach ([$questionA, $questionB] as $q) {
            foreach ($this->fourValidAnswers() as $ans) {
                $q->answers()->create($ans);
            }
        }

        $examA = Exam::create([
            'subject_id' => $subject->id,
            'code' => 'EX-A-01',
            'title' => 'De thi Teacher A',
            'duration' => 30,
            'total_questions' => 0,
            'pass_score' => 5.00,
            'status' => 'draft',
            'created_by' => $teacherA->id,
        ]);
        $examB = Exam::create([
            'subject_id' => $subject->id,
            'code' => 'EX-B-01',
            'title' => 'De thi Teacher B',
            'duration' => 30,
            'total_questions' => 0,
            'pass_score' => 5.00,
            'status' => 'draft',
            'created_by' => $teacherB->id,
        ]);

        $sessionA = ExamSession::create([
            'exam_id' => $examA->id,
            'created_by' => $teacherA->id,
            'title' => 'Ca thi Teacher A',
            'room' => 'P.101',
            'duration' => 30,
            'status' => ExamSessionStatus::Ended->value,
        ]);
        $resultA = ExamResult::create([
            'exam_session_id' => $sessionA->id,
            'exam_id' => $examA->id,
            'user_id' => $student->id,
            'attempt_number' => 1,
            'score' => 8.50,
            'status' => ExamResultStatus::Submitted->value,
            'started_at' => now()->subMinutes(10),
            'submitted_at' => now(),
            'violation_count' => 0,
        ]);

        // 1. Teacher A only sees own questions/exams/counts and is blocked from Teacher B's records
        Sanctum::actingAs($teacherA);

        $this->getJson("/api/v1/teacher/questions?created_by={$teacherB->id}")
            ->assertStatus(200)
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.id', $questionA->id);

        $this->getJson("/api/v1/teacher/questions/{$questionB->id}")->assertStatus(403);
        $this->putJson("/api/v1/teacher/questions/{$questionB->id}", ['content' => 'Hack'])->assertStatus(403);
        $this->deleteJson("/api/v1/teacher/questions/{$questionB->id}")->assertStatus(403);
        $this->postJson('/api/v1/teacher/questions/batch-delete', [
            'ids' => [$questionA->id, $questionB->id],
        ])->assertStatus(403);

        $this->getJson('/api/v1/teacher/exams')
            ->assertStatus(200)
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.id', $examA->id);

        $this->getJson("/api/v1/teacher/exams/{$examB->id}")->assertStatus(403);
        $this->putJson("/api/v1/teacher/exams/{$examB->id}", ['title' => 'Hack'])->assertStatus(403);
        $this->deleteJson("/api/v1/teacher/exams/{$examB->id}")->assertStatus(403);

        // Teacher A cannot attach Teacher B's question to Exam A
        $this->putJson("/api/v1/teacher/exams/{$examA->id}/questions", [
            'questions' => [
                ['question_id' => $questionB->id, 'score' => 10.0, 'order' => 1],
            ],
        ])->assertStatus(422);

        // Folder counts & dashboard reflect ONLY Teacher A's data
        $this->getJson('/api/v1/teacher/subjects')
            ->assertStatus(200)
            ->assertJsonPath('data.0.questions_count', 1)
            ->assertJsonPath('data.0.exams_count', 1);

        $this->getJson('/api/v1/teacher/dashboard')
            ->assertStatus(200)
            ->assertJsonPath('data.kpi.questions_count', 1)
            ->assertJsonPath('data.kpi.exams_count', 1)
            ->assertJsonPath('data.kpi.sessions_count', 1);

        // 2. Teacher B cannot see Teacher A's session or result
        Sanctum::actingAs($teacherB);

        $this->getJson('/api/v1/teacher/results/sessions')
            ->assertStatus(200)
            ->assertJsonPath('meta.total', 0);

        $this->getJson("/api/v1/teacher/results/sessions/{$sessionA->id}")->assertStatus(403);
        $this->getJson("/api/v1/teacher/results/{$resultA->id}")->assertStatus(403);

        // 3. Admin reuses the EXACT same endpoints with full access to everyone's data
        Sanctum::actingAs($admin);

        $this->getJson('/api/v1/teacher/questions')
            ->assertStatus(200)
            ->assertJsonPath('meta.total', 2);

        $this->getJson("/api/v1/teacher/questions?created_by={$teacherB->id}")
            ->assertStatus(200)
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.id', $questionB->id);

        $this->putJson("/api/v1/teacher/questions/{$questionA->id}", [
            'content' => 'Admin da cap nhat cau hoi A',
        ])->assertStatus(200)
            ->assertJsonPath('data.content', 'Admin da cap nhat cau hoi A');

        $this->getJson('/api/v1/teacher/exams')
            ->assertStatus(200)
            ->assertJsonPath('meta.total', 2);

        $this->putJson("/api/v1/teacher/exams/{$examB->id}/questions", [
            'questions' => [
                ['question_id' => $questionA->id, 'score' => 5.0, 'order' => 1],
                ['question_id' => $questionB->id, 'score' => 5.0, 'order' => 2],
            ],
        ])->assertStatus(200)
            ->assertJsonPath('data.total_questions', 2);

        $this->getJson('/api/v1/teacher/subjects')
            ->assertStatus(200)
            ->assertJsonPath('data.0.questions_count', 2)
            ->assertJsonPath('data.0.exams_count', 2);

        $this->getJson('/api/v1/teacher/results/sessions')
            ->assertStatus(200)
            ->assertJsonPath('meta.total', 1);

        $this->getJson("/api/v1/teacher/results/{$resultA->id}")
            ->assertStatus(200)
            ->assertJsonPath('data.result.id', $resultA->id);

        $this->getJson('/api/v1/teacher/dashboard')
            ->assertStatus(200)
            ->assertJsonPath('data.kpi.questions_count', 2)
            ->assertJsonPath('data.kpi.exams_count', 2);
    }

    public function test_teacher_can_get_random_stats_pick_random_questions_and_auto_generate_variants(): void
    {
        $teacher = $this->actingAsTeacher();
        $subject = Subject::create(['code' => 'SHF101', 'name' => 'Lap trinh Mang']);
        $chapter1 = Chapter::create(['subject_id' => $subject->id, 'name' => 'Chuong 1', 'order' => 1]);
        $chapter2 = Chapter::create(['subject_id' => $subject->id, 'name' => 'Chuong 2', 'order' => 2]);

        foreach (['easy', 'easy', 'medium', 'hard'] as $index => $difficulty) {
            $q = Question::create([
                'subject_id' => $subject->id,
                'chapter_id' => $index < 3 ? $chapter1->id : $chapter2->id,
                'content' => "Cau hoi tron {$index}",
                'type' => 'single_choice',
                'difficulty' => $difficulty,
                'created_by' => $teacher->id,
                'status' => 'active',
            ]);
            foreach ($this->fourValidAnswers() as $ans) {
                $q->answers()->create($ans);
            }
        }

        // 1. Random stats breakdown per chapter & difficulty
        $this->getJson("/api/v1/teacher/questions/random-stats?subject_id={$subject->id}")
            ->assertStatus(200)
            ->assertJsonPath('data.totals.total', 4)
            ->assertJsonPath('data.totals.easy', 2)
            ->assertJsonPath('data.totals.medium', 1)
            ->assertJsonPath('data.totals.hard', 1)
            ->assertJsonCount(2, 'data.chapters');

        // 2. Random questions endpoint (sequence diagram question_generate_random_sq)
        $this->getJson("/api/v1/teacher/questions/random?subject_id={$subject->id}&easy=1&medium=1&hard=1")
            ->assertStatus(200)
            ->assertJsonCount(3, 'data');

        // Fail with 422 when asking more than available
        $this->getJson("/api/v1/teacher/questions/random?subject_id={$subject->id}&hard=5")
            ->assertStatus(422);

        // 3. Auto-generate 3 exam variants at once with published status
        $this->postJson('/api/v1/teacher/exams/auto-generate', [
            'subject_id' => $subject->id,
            'title' => 'De thi giua ky Mang',
            'duration' => 45,
            'pass_score' => 5.0,
            'status' => 'published',
            'variant_count' => 3,
            'criteria' => [
                ['chapter_id' => $chapter1->id, 'difficulty' => 'easy', 'quantity' => 2],
                ['chapter_id' => $chapter1->id, 'difficulty' => 'medium', 'quantity' => 1],
                ['chapter_id' => $chapter2->id, 'difficulty' => 'hard', 'quantity' => 1],
            ],
        ])->assertStatus(201)
            ->assertJsonPath('data.count', 3)
            ->assertJsonCount(3, 'data.exams')
            ->assertJsonPath('data.exams.0.total_questions', 4)
            ->assertJsonPath('data.exams.0.status', 'published');
    }
}
