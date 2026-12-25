<?php

namespace Tests\Feature\Teacher;

use App\Enums\ExamResultStatus;
use App\Enums\ExamSessionStatus;
use App\Enums\ExamStatus;
use App\Enums\LateSubmitPolicy;
use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Enums\ViolationPenaltyMode;
use App\Enums\ViolationType;
use App\Models\Answer;
use App\Models\Exam;
use App\Models\ExamResult;
use App\Models\ExamResultQuestion;
use App\Models\ExamSession;
use App\Models\Question;
use App\Models\StudentAnswer;
use App\Models\Subject;
use App\Models\User;
use App\Services\GradingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AntiCheatingAndGradingTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Tạo nhanh một bộ Ca thi + Đề thi 5 câu (mỗi câu 2.0 điểm = tổng 10.0) + Bài làm của thí sinh trả lời đúng 4/5 câu (raw_score = 8.00).
     *
     * @param  array<string, mixed>  $sessionOverrides
     * @return array{teacher: User, student: User, session: ExamSession, result: ExamResult}
     */
    private function createAttemptFixture(array $sessionOverrides = []): array
    {
        $teacher = User::factory()->create([
            'role' => UserRole::Teacher->value,
            'status' => UserStatus::Active->value,
        ]);

        $student = User::factory()->create([
            'role' => UserRole::Student->value,
            'status' => UserStatus::Active->value,
            'student_code' => 'SV'.random_int(10000, 99999),
        ]);

        $subject = Subject::create([
            'code' => 'AC'.random_int(100, 999),
            'name' => 'Kỹ thuật phần mềm',
        ]);

        $exam = Exam::create([
            'subject_id' => $subject->id,
            'code' => 'EX-AC-'.random_int(1000, 9999),
            'title' => 'Đề kiểm tra chống gian lận',
            'duration' => 45,
            'total_questions' => 5,
            'pass_score' => 5.0,
            'status' => ExamStatus::Published->value,
            'created_by' => $teacher->id,
        ]);

        $session = ExamSession::create(array_merge([
            'exam_id' => $exam->id,
            'created_by' => $teacher->id,
            'title' => 'Ca thi chống gian lận',
            'room' => 'P.301',
            'access_code' => 'PIN'.random_int(1000, 9999),
            'duration' => 45,
            'start_time' => now()->subMinutes(10),
            'end_time' => now()->addMinutes(35),
            'full_screen_lock' => true,
            'block_tab_switch' => true,
            'max_violations' => 5,
            'auto_submit_on_violation' => true,
            'late_submit_policy' => LateSubmitPolicy::AutoSubmit->value,
            'violation_penalty_mode' => ViolationPenaltyMode::Proportional->value,
            'status' => ExamSessionStatus::Ongoing->value,
        ], $sessionOverrides));

        $result = ExamResult::create([
            'exam_session_id' => $session->id,
            'exam_id' => $exam->id,
            'user_id' => $student->id,
            'attempt_number' => 1,
            'status' => ExamResultStatus::InProgress->value,
            'started_at' => now()->subMinutes(10),
            'ip_address' => '127.0.0.1',
            'violation_count' => 0,
        ]);

        for ($i = 1; $i <= 5; $i++) {
            $question = Question::create([
                'subject_id' => $subject->id,
                'content' => "Câu hỏi số {$i}",
                'type' => 'single_choice',
                'difficulty' => 'medium',
                'status' => 'active',
                'created_by' => $teacher->id,
            ]);

            $correctAnswer = null;
            $wrongAnswer = null;
            foreach (['A', 'B', 'C', 'D'] as $idx => $letter) {
                $ans = Answer::create([
                    'question_id' => $question->id,
                    'content' => "Đáp án {$letter}",
                    'is_correct' => $idx === 0,
                    'order' => $idx + 1,
                ]);
                if ($idx === 0) {
                    $correctAnswer = $ans;
                } elseif ($idx === 1) {
                    $wrongAnswer = $ans;
                }
            }

            ExamResultQuestion::create([
                'exam_result_id' => $result->id,
                'question_id' => $question->id,
                'score' => 2.00,
                'order' => $i,
            ]);

            // Trả lời đúng 4 câu đầu (8.00 điểm gốc), sai câu 5
            StudentAnswer::create([
                'exam_result_id' => $result->id,
                'question_id' => $question->id,
                'answer_id' => $i <= 4 ? $correctAnswer->id : $wrongAnswer->id,
            ]);
        }

        return compact('teacher', 'student', 'session', 'result');
    }

    public function test_proportional_violation_penalty_deducts_40_percent_for_2_of_5_violations(): void
    {
        $fixture = $this->createAttemptFixture([
            'max_violations' => 5,
            'violation_penalty_mode' => ViolationPenaltyMode::Proportional->value,
        ]);

        Sanctum::actingAs($fixture['student']);

        // Vi phạm 1: screenshot_attempt (chụp màn hình PrintScreen / Win+Shift+S)
        $this->postJson("/api/v1/student/results/{$fixture['result']->id}/violations", [
            'type' => ViolationType::ScreenshotAttempt->value,
            'detail' => 'Nhấn phím PrintScreen chụp màn hình',
        ])
            ->assertOk()
            ->assertJsonPath('data.recorded', true)
            ->assertJsonPath('data.violation_count', 1)
            ->assertJsonPath('data.estimated_penalty_percent', 20)
            ->assertJsonPath('data.force_submitted', false);

        // Chống spam: gửi đúp screenshot_attempt trong vòng 3 giây bị debounce
        $this->postJson("/api/v1/student/results/{$fixture['result']->id}/violations", [
            'type' => ViolationType::ScreenshotAttempt->value,
            'detail' => 'Trùng sự kiện',
        ])
            ->assertOk()
            ->assertJsonPath('data.debounced', true)
            ->assertJsonPath('data.violation_count', 1);

        // Vi phạm 2: tab_switch -> tổng 2/5 = 40%
        $this->postJson("/api/v1/student/results/{$fixture['result']->id}/violations", [
            'type' => ViolationType::TabSwitch->value,
            'detail' => 'Chuyển sang tab khác',
        ])
            ->assertOk()
            ->assertJsonPath('data.violation_count', 2)
            ->assertJsonPath('data.estimated_penalty_percent', 40)
            ->assertJsonPath('data.force_submitted', false);

        // Khi nộp bài: điểm gốc 8.00, trừ 40% -> còn 4.80
        $graded = app(GradingService::class)->gradeResult($fixture['result']->fresh());
        $this->assertSame(8.0, (float) $graded->raw_score);
        $this->assertSame(40.0, (float) $graded->penalty_percent);
        $this->assertSame(4.8, (float) $graded->score);
    }

    public function test_hitting_max_violations_auto_submits_and_applies_zero_score(): void
    {
        $fixture = $this->createAttemptFixture([
            'max_violations' => 2,
            'auto_submit_on_violation' => true,
            'violation_penalty_mode' => ViolationPenaltyMode::Proportional->value,
        ]);

        Sanctum::actingAs($fixture['student']);

        $this->postJson("/api/v1/student/results/{$fixture['result']->id}/violations", [
            'type' => ViolationType::TabSwitch->value,
        ])->assertOk()->assertJsonPath('data.force_submitted', false);

        $this->postJson("/api/v1/student/results/{$fixture['result']->id}/violations", [
            'type' => ViolationType::CopyPaste->value,
        ])
            ->assertOk()
            ->assertJsonPath('data.violation_count', 2)
            ->assertJsonPath('data.force_submitted', true)
            ->assertJsonPath('data.reason', 'max_violations_reached')
            ->assertJsonPath('data.result.status', ExamResultStatus::AutoSubmitted->value)
            ->assertJsonPath('data.result.raw_score', 8)
            ->assertJsonPath('data.result.penalty_percent', 100)
            ->assertJsonPath('data.result.score', 0);
    }

    public function test_zero_any_and_zero_on_limit_penalty_modes_work_as_configured(): void
    {
        // 1. zero_any: 1 vi phạm -> 0 điểm luôn
        $zeroAny = $this->createAttemptFixture([
            'max_violations' => 5,
            'violation_penalty_mode' => ViolationPenaltyMode::ZeroAny->value,
        ]);
        $zeroAny['result']->update(['violation_count' => 1]);
        $gradedAny = app(GradingService::class)->gradeResult($zeroAny['result']->fresh());
        $this->assertSame(8.0, (float) $gradedAny->raw_score);
        $this->assertSame(100.0, (float) $gradedAny->penalty_percent);
        $this->assertSame(0.0, (float) $gradedAny->score);

        // 2. zero_on_limit: 2/5 giữ nguyên 8.00; 5/5 -> 0.00
        $zeroLimit = $this->createAttemptFixture([
            'max_violations' => 5,
            'violation_penalty_mode' => ViolationPenaltyMode::ZeroOnLimit->value,
        ]);
        $zeroLimit['result']->update(['violation_count' => 2]);
        $gradedUnder = app(GradingService::class)->gradeResult($zeroLimit['result']->fresh());
        $this->assertSame(8.0, (float) $gradedUnder->score);
        $this->assertSame(0.0, (float) $gradedUnder->penalty_percent);

        $zeroLimit['result']->update(['violation_count' => 5]);
        $gradedAtLimit = app(GradingService::class)->gradeResult($zeroLimit['result']->fresh());
        $this->assertSame(0.0, (float) $gradedAtLimit->score);
        $this->assertSame(100.0, (float) $gradedAtLimit->penalty_percent);
    }

    public function test_late_submit_policy_auto_submits_or_gives_zero_when_expired(): void
    {
        // Case A: late_submit_policy = auto_submit -> hết giờ tự chấm 8.00 điểm
        $autoFixture = $this->createAttemptFixture([
            'end_time' => now()->subMinute(),
            'late_submit_policy' => LateSubmitPolicy::AutoSubmit->value,
        ]);
        Sanctum::actingAs($autoFixture['teacher']);

        $this->getJson("/api/v1/teacher/sessions/{$autoFixture['session']->id}/monitor")
            ->assertOk()
            ->assertJsonPath('data.students.0.status', ExamResultStatus::AutoSubmitted->value)
            ->assertJsonPath('data.students.0.raw_score', 8)
            ->assertJsonPath('data.students.0.score', 8);

        // Case B: late_submit_policy = zero_score -> hết giờ chưa nộp bị 0.00 điểm
        $zeroFixture = $this->createAttemptFixture([
            'end_time' => now()->subMinute(),
            'late_submit_policy' => LateSubmitPolicy::ZeroScore->value,
        ]);
        Sanctum::actingAs($zeroFixture['teacher']);

        $this->getJson("/api/v1/teacher/sessions/{$zeroFixture['session']->id}/monitor")
            ->assertOk()
            ->assertJsonPath('data.students.0.status', ExamResultStatus::AutoSubmitted->value)
            ->assertJsonPath('data.students.0.raw_score', 8)
            ->assertJsonPath('data.students.0.penalty_percent', 100)
            ->assertJsonPath('data.students.0.score', 0);
    }

    public function test_teacher_can_warn_and_disqualify_and_other_teacher_is_forbidden(): void
    {
        $fixture = $this->createAttemptFixture([
            'max_violations' => 5,
            'violation_penalty_mode' => ViolationPenaltyMode::Proportional->value,
        ]);
        $fixture['result']->update(['violation_count' => 2]);

        Sanctum::actingAs($fixture['teacher']);

        // 1. Cảnh báo nhắc nhở KHÔNG làm tăng violation_count
        $this->postJson("/api/v1/teacher/results/{$fixture['result']->id}/warn", [
            'message' => 'Đề nghị tập trung làm bài, không chuyển tab.',
        ])->assertCreated()
            ->assertJsonPath('data.type', ViolationType::TeacherWarning->value);

        $this->assertSame(2, $fixture['result']->fresh()->violation_count);

        // 2. Đình chỉ thi chọn trừ theo tỷ lệ (zero_score = false) -> 8.00 trừ 40% = 4.80
        $this->postJson("/api/v1/teacher/results/{$fixture['result']->id}/disqualify", [
            'reason' => 'Vi phạm quy chế phòng thi',
            'zero_score' => false,
        ])
            ->assertOk()
            ->assertJsonPath('data.status', ExamResultStatus::Disqualified->value)
            ->assertJsonPath('data.raw_score', 8)
            ->assertJsonPath('data.penalty_percent', 40)
            ->assertJsonPath('data.score', 4.8);

        // 3. Đình chỉ thi chọn 0 điểm luôn (zero_score = true) -> 0.00
        $this->postJson("/api/v1/teacher/results/{$fixture['result']->id}/disqualify", [
            'reason' => 'Dùng tài liệu cấm',
            'zero_score' => true,
        ])
            ->assertOk()
            ->assertJsonPath('data.score', 0)
            ->assertJsonPath('data.penalty_percent', 100);

        // 4. Giảng viên khác không được phép giám sát / cảnh báo / đình chỉ
        $otherTeacher = User::factory()->create([
            'role' => UserRole::Teacher->value,
            'status' => UserStatus::Active->value,
        ]);
        Sanctum::actingAs($otherTeacher);

        $this->getJson("/api/v1/teacher/sessions/{$fixture['session']->id}/monitor")->assertForbidden();
        $this->postJson("/api/v1/teacher/results/{$fixture['result']->id}/warn", ['message' => 'test'])->assertForbidden();
        $this->postJson("/api/v1/teacher/results/{$fixture['result']->id}/disqualify", ['reason' => 'test'])->assertForbidden();
    }
}
