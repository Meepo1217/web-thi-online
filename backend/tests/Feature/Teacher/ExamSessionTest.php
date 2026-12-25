<?php

namespace Tests\Feature\Teacher;

use App\Enums\ExamResultStatus;
use App\Enums\ExamSessionStatus;
use App\Enums\ExamStatus;
use App\Enums\LateSubmitPolicy;
use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Enums\ViolationPenaltyMode;
use App\Models\Answer;
use App\Models\Exam;
use App\Models\ExamResult;
use App\Models\ExamResultQuestion;
use App\Models\ExamSession;
use App\Models\Question;
use App\Models\StudentAnswer;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ExamSessionTest extends TestCase
{
    use RefreshDatabase;

    private function createTeacherAndExam(): array
    {
        $teacher = User::factory()->create([
            'role' => UserRole::Teacher->value,
            'status' => UserStatus::Active->value,
        ]);

        $subject = Subject::create(['code' => 'SES101', 'name' => 'Lập trình Laravel']);
        $question = Question::create([
            'subject_id' => $subject->id,
            'content' => 'Laravel dùng ORM nào?',
            'type' => 'single_choice',
            'difficulty' => 'easy',
            'status' => 'active',
            'created_by' => $teacher->id,
        ]);

        $correctAns = Answer::create(['question_id' => $question->id, 'content' => 'Eloquent', 'is_correct' => true, 'order' => 1]);
        Answer::create(['question_id' => $question->id, 'content' => 'Hibernate', 'is_correct' => false, 'order' => 2]);
        Answer::create(['question_id' => $question->id, 'content' => 'Prisma', 'is_correct' => false, 'order' => 3]);
        Answer::create(['question_id' => $question->id, 'content' => 'TypeORM', 'is_correct' => false, 'order' => 4]);

        $exam = Exam::create([
            'subject_id' => $subject->id,
            'code' => 'EX-SES-01',
            'title' => 'Đề kiểm tra Laravel',
            'duration' => 45,
            'total_questions' => 1,
            'pass_score' => 5.0,
            'status' => ExamStatus::Draft->value,
            'created_by' => $teacher->id,
        ]);
        $exam->questions()->attach($question->id, ['score' => 10.0, 'order' => 1]);

        return compact('teacher', 'subject', 'exam', 'question', 'correctAns');
    }

    public function test_teacher_can_crud_extend_and_force_end_exam_sessions(): void
    {
        $fixture = $this->createTeacherAndExam();
        Sanctum::actingAs($fixture['teacher']);

        // 1. Tạo ca thi mới từ đề thi (auto-publish đề nháp)
        $createRes = $this->postJson('/api/v1/teacher/sessions', [
            'exam_id' => $fixture['exam']->id,
            'title' => 'Ca thi sáng Thứ 3',
            'room' => 'HA6 - P.305',
            'department' => 'KHOA CNTT',
            'access_code' => 'PIN6868',
            'duration' => 45,
            'start_time' => now()->subMinutes(5)->toISOString(),
            'end_time' => now()->addMinutes(40)->toISOString(),
            'max_violations' => 5,
            'auto_submit_on_violation' => true,
            'late_submit_policy' => LateSubmitPolicy::AutoSubmit->value,
            'violation_penalty_mode' => ViolationPenaltyMode::Proportional->value,
        ]);

        $createRes->assertCreated()
            ->assertJsonPath('data.title', 'Ca thi sáng Thứ 3')
            ->assertJsonPath('data.access_code', 'PIN6868')
            ->assertJsonPath('data.status', ExamSessionStatus::Ongoing->value)
            ->assertJsonPath('data.violation_penalty_mode', ViolationPenaltyMode::Proportional->value);

        $sessionId = $createRes->json('data.id');
        $this->assertSame(ExamStatus::Published->value, $fixture['exam']->fresh()->status);

        // 2. Lấy danh sách ca thi của giảng viên
        $this->getJson('/api/v1/teacher/sessions')
            ->assertOk()
            ->assertJsonCount(1, 'data');

        // 3. Gia hạn thêm 15 phút
        $this->patchJson("/api/v1/teacher/sessions/{$sessionId}/extend-time", [
            'extra_minutes' => 15,
        ])
            ->assertOk()
            ->assertJsonPath('data.duration', 60);

        // 4. Có 1 thí sinh đang làm dở -> kết thúc sớm sẽ tự thu bài & chấm điểm
        $student = User::factory()->create([
            'role' => UserRole::Student->value,
            'status' => UserStatus::Active->value,
        ]);
        $result = ExamResult::create([
            'exam_session_id' => $sessionId,
            'exam_id' => $fixture['exam']->id,
            'user_id' => $student->id,
            'attempt_number' => 1,
            'status' => ExamResultStatus::InProgress->value,
            'started_at' => now()->subMinutes(5),
        ]);
        ExamResultQuestion::create([
            'exam_result_id' => $result->id,
            'question_id' => $fixture['question']->id,
            'score' => 10.0,
            'order' => 1,
        ]);
        StudentAnswer::create([
            'exam_result_id' => $result->id,
            'question_id' => $fixture['question']->id,
            'answer_id' => $fixture['correctAns']->id,
        ]);

        $this->postJson("/api/v1/teacher/sessions/{$sessionId}/force-end")
            ->assertOk()
            ->assertJsonPath('data.auto_submitted_count', 1)
            ->assertJsonPath('data.session.status', ExamSessionStatus::Ended->value);

        $result->refresh();
        $this->assertSame(ExamResultStatus::AutoSubmitted->value, $result->status);
        $this->assertSame(10.0, (float) $result->score);

        // 5. Không thể xóa ca thi đã có bài làm
        $this->deleteJson("/api/v1/teacher/sessions/{$sessionId}")
            ->assertUnprocessable();

        // 6. Giảng viên khác bị chặn 403
        $otherTeacher = User::factory()->create([
            'role' => UserRole::Teacher->value,
            'status' => UserStatus::Active->value,
        ]);
        Sanctum::actingAs($otherTeacher);
        $this->getJson("/api/v1/teacher/sessions/{$sessionId}")->assertForbidden();
        $this->patchJson("/api/v1/teacher/sessions/{$sessionId}/extend-time", ['extra_minutes' => 10])->assertForbidden();
    }

    public function test_official_session_uses_auto_room_code_hidden_until_student_searches_exact_room(): void
    {
        $fixture = $this->createTeacherAndExam();
        Sanctum::actingAs($fixture['teacher']);

        $officialRes = $this->postJson('/api/v1/teacher/sessions', [
            'exam_id' => $fixture['exam']->id,
            'title' => 'Kỳ thi chính thức bảo mật phòng',
            'session_type' => 'official',
            'duration' => 45,
            'start_time' => now()->subMinutes(5)->toISOString(),
            'end_time' => now()->addMinutes(40)->toISOString(),
        ]);

        $officialRes->assertCreated()
            ->assertJsonPath('data.visibility', 'pin')
            ->assertJsonPath('data.access_code', null);

        $officialId = (int) $officialRes->json('data.id');
        $officialRoom = (string) $officialRes->json('data.room');
        $this->assertMatchesRegularExpression('/^PH-[A-Z0-9]{6}$/', $officialRoom);

        $practiceRes = $this->postJson('/api/v1/teacher/sessions', [
            'exam_id' => $fixture['exam']->id,
            'title' => 'Thi thử công khai',
            'session_type' => 'practice',
            'duration' => 30,
            'start_time' => now()->subMinutes(5)->toISOString(),
            'end_time' => now()->addMinutes(40)->toISOString(),
        ]);

        $practiceRes->assertCreated()
            ->assertJsonPath('data.visibility', 'public')
            ->assertJsonPath('data.access_code', null);
        $practiceId = (int) $practiceRes->json('data.id');

        $student = User::factory()->create([
            'role' => UserRole::Student->value,
            'status' => UserStatus::Active->value,
        ]);
        Sanctum::actingAs($student);

        // Không tìm kiếm: chỉ hiện phòng public (practice), ẩn phòng official
        $publicList = $this->getJson('/api/student/exams');
        $publicIds = collect($publicList->json('data.exams'))->pluck('id')->all();
        $this->assertContains($practiceId, $publicIds);
        $this->assertNotContains($officialId, $publicIds);

        // Tìm kiếm theo tên đề không được lộ phòng official
        $titleSearchList = $this->getJson('/api/student/exams?search=chính thức');
        $titleSearchIds = collect($titleSearchList->json('data.exams'))->pluck('id')->all();
        $this->assertNotContains($officialId, $titleSearchIds);

        // Nhập đúng mã phòng thi -> hiển thị phòng official và vào thi không cần mã PIN
        $roomSearchList = $this->getJson('/api/student/exams?search='.strtolower($officialRoom));
        $roomSearchIds = collect($roomSearchList->json('data.exams'))->pluck('id')->all();
        $this->assertContains($officialId, $roomSearchIds);

        $this->postJson("/api/student/exams/{$officialId}/start")
            ->assertCreated()
            ->assertJsonPath('data.attempt.exam_session_id', $officialId);
    }

    public function test_teacher_can_collect_single_attempt_and_view_accurate_question_counts_in_session_results(): void
    {
        $fixture = $this->createTeacherAndExam();
        $student = User::factory()->create([
            'role' => UserRole::Student->value,
            'status' => UserStatus::Active->value,
            'class_room' => '67PM1',
        ]);

        $session = ExamSession::create([
            'exam_id' => $fixture['exam']->id,
            'created_by' => $fixture['teacher']->id,
            'title' => 'Ca thi thu bài trực tiếp',
            'room' => 'PH-CL001',
            'duration' => 45,
            'status' => ExamSessionStatus::Ongoing->value,
        ]);

        $result = ExamResult::create([
            'exam_session_id' => $session->id,
            'exam_id' => $fixture['exam']->id,
            'user_id' => $student->id,
            'attempt_number' => 1,
            'status' => ExamResultStatus::InProgress->value,
            'started_at' => now()->subMinutes(5),
        ]);
        ExamResultQuestion::create([
            'exam_result_id' => $result->id,
            'question_id' => $fixture['question']->id,
            'score' => 10.0,
            'order' => 1,
        ]);
        StudentAnswer::create([
            'exam_result_id' => $result->id,
            'question_id' => $fixture['question']->id,
            'answer_id' => $fixture['correctAns']->id,
        ]);

        Sanctum::actingAs($fixture['teacher']);

        $this->postJson("/api/v1/teacher/results/{$result->id}/collect")
            ->assertOk()
            ->assertJsonPath('data.status', ExamResultStatus::AutoSubmitted->value)
            ->assertJsonPath('data.score', 10);

        $this->getJson("/api/v1/teacher/results/sessions/{$session->id}")
            ->assertOk()
            ->assertJsonPath('data.0.total_questions', 1)
            ->assertJsonPath('data.0.correct_count', 1)
            ->assertJsonPath('data.0.wrong_count', 0)
            ->assertJsonPath('data.0.student.class_room', '67PM1');

        $this->getJson("/api/v1/teacher/results/{$result->id}")
            ->assertOk()
            ->assertJsonPath('data.summary.correct_count', 1)
            ->assertJsonCount(1, 'data.questions');
    }

    public function test_nobody_can_start_or_continue_exam_after_teacher_force_ends_session(): void
    {
        $fixture = $this->createTeacherAndExam();
        $activeStudent = User::factory()->create([
            'role' => UserRole::Student->value,
            'status' => UserStatus::Active->value,
        ]);
        $lateStudent = User::factory()->create([
            'role' => UserRole::Student->value,
            'status' => UserStatus::Active->value,
        ]);

        $session = ExamSession::create([
            'exam_id' => $fixture['exam']->id,
            'created_by' => $fixture['teacher']->id,
            'title' => 'Ca thi khóa sau khi thu bài',
            'room' => 'PH-LOCK01',
            'visibility' => 'public',
            'duration' => 60,
            'max_attempts' => 5,
            'start_time' => now()->subMinutes(5),
            'end_time' => now()->addMinutes(55),
            'status' => ExamSessionStatus::Ongoing->value,
        ]);

        // Active student starts while open
        Sanctum::actingAs($activeStudent);
        $startRes = $this->postJson("/api/student/exams/{$session->id}/start")->assertCreated();
        $attemptId = (int) $startRes->json('data.attempt.attempt_id');

        // Teacher presses "Thu bài & Đóng phòng thi" (force-end)
        Sanctum::actingAs($fixture['teacher']);
        $this->postJson("/api/v1/teacher/sessions/{$session->id}/force-end")
            ->assertOk()
            ->assertJsonPath('data.auto_submitted_count', 1)
            ->assertJsonPath('data.session.status', ExamSessionStatus::Ended->value);

        // Existing student CANNOT save answers, bookmark, take, or start a new attempt (even with max_attempts = 5)
        Sanctum::actingAs($activeStudent);
        $this->postJson('/api/answers', [
            'attempt_id' => $attemptId,
            'question_id' => $fixture['question']->id,
            'option_id' => $fixture['correctAns']->id,
        ])->assertStatus(409)->assertJsonPath('error_code', 'AttemptCompleted');

        $this->getJson("/api/exam-attempts/{$attemptId}")
            ->assertStatus(409)
            ->assertJsonPath('error_code', 'AttemptCompleted');

        $this->postJson("/api/student/exams/{$session->id}/start")
            ->assertStatus(409)
            ->assertJsonPath('error_code', 'SessionClosed');

        // New student CANNOT start either
        Sanctum::actingAs($lateStudent);
        $this->postJson("/api/student/exams/{$session->id}/start")
            ->assertStatus(409)
            ->assertJsonPath('error_code', 'SessionClosed');
    }
}
