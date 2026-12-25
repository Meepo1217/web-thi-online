<?php

namespace Tests\Feature\Student;

use App\Models\Answer;
use App\Models\Exam;
use App\Models\ExamResult;
use App\Models\ExamSession;
use App\Models\Question;
use App\Models\StudentAnswer;
use App\Models\Subject;
use App\Models\User;
use Database\Seeders\StudentExamSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class StudentExamTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Provide student exam API endpoints.
     *
     * @return array<string, array{method: string, uri: string}>
     */
    public static function studentExamEndpointsProvider(): array
    {
        return [
            'list exams' => ['method' => 'GET', 'uri' => '/api/student/exams'],
            'show exam detail' => ['method' => 'GET', 'uri' => '/api/student/exams/1'],
        ];
    }

    /**
     * Provide unauthorized account types across student exam endpoints.
     *
     * @return array<string, array{accountType: string, method: string, uri: string}>
     */
    public static function unauthorizedAccountsAndEndpointsProvider(): array
    {
        $cases = [];
        $accountTypes = ['teacher', 'admin', 'inactive_student'];

        foreach ($accountTypes as $accountType) {
            foreach (self::studentExamEndpointsProvider() as $endpointLabel => $endpoint) {
                $cases["{$accountType} on {$endpointLabel}"] = [
                    'accountType' => $accountType,
                    'method' => $endpoint['method'],
                    'uri' => $endpoint['uri'],
                ];
            }
        }

        return $cases;
    }

    /**
     * Provide invalid query parameters for listing student exam sessions.
     *
     * @return array<string, array{query: array<string, mixed>, errorField: string, errorMessage: string}>
     */
    public static function invalidListQueryProvider(): array
    {
        return [
            'invalid filter value' => [
                'query' => ['filter' => 'archived'],
                'errorField' => 'filter',
                'errorMessage' => 'Bộ lọc danh mục bài thi không hợp lệ.',
            ],
            'invalid availability value' => [
                'query' => ['availability' => 'expired'],
                'errorField' => 'availability',
                'errorMessage' => 'Bộ lọc trạng thái mở phòng không hợp lệ.',
            ],
            'page smaller than 1' => [
                'query' => ['page' => 0],
                'errorField' => 'page',
                'errorMessage' => 'Số trang phải lớn hơn hoặc bằng 1.',
            ],
            'per_page smaller than 1' => [
                'query' => ['per_page' => 0],
                'errorField' => 'per_page',
                'errorMessage' => 'Số lượng bài thi mỗi trang tối thiểu là 1.',
            ],
            'per_page exceeding 50' => [
                'query' => ['per_page' => 51],
                'errorField' => 'per_page',
                'errorMessage' => 'Số lượng bài thi mỗi trang không được vượt quá 50.',
            ],
        ];
    }

    /**
     * Provide search keywords matching different session, exam, subject, and teacher fields.
     *
     * @return array<string, array{keyword: string}>
     */
    public static function matchingSearchKeywordProvider(): array
    {
        return [
            'by session title' => ['keyword' => 'laravel'],
            'by exam code' => ['keyword' => 'exam-web-99'],
            'by room' => ['keyword' => 'p.302'],
            'by department' => ['keyword' => 'lý luận chính trị'],
            'by teacher author name' => ['keyword' => 'hoàng nam'],
        ];
    }

    #[DataProvider('studentExamEndpointsProvider')]
    public function test_returns_401_when_unauthenticated_user_requests_exam_endpoint(
        string $method,
        string $uri,
    ): void {
        $response = $this->json($method, $uri);

        $response->assertUnauthorized();
    }

    #[DataProvider('unauthorizedAccountsAndEndpointsProvider')]
    public function test_returns_403_when_non_student_or_inactive_user_requests_exam_endpoint(
        string $accountType,
        string $method,
        string $uri,
    ): void {
        $user = match ($accountType) {
            'teacher' => User::factory()->teacher()->create(),
            'admin' => User::factory()->create(['role' => 'admin', 'student_code' => null]),
            default => User::factory()->student('21020088')->inactive()->create(),
        };
        $token = $user->createToken('test-token')->plainTextToken;

        $response = $this->withToken($token)->json($method, $uri);

        $response->assertForbidden()
            ->assertJsonPath('status', 'error')
            ->assertJsonPath('message', 'Tài khoản không có quyền truy cập cổng Sinh viên.');
    }

    public function test_lists_only_visible_sessions_ordered_by_availability_without_leaking_answers(): void
    {
        $this->travelTo('2026-12-10 09:00:00');
        $student = User::factory()->student('21020015')->create();
        $otherStudent = User::factory()->student('21020099')->create();
        $teacher = User::factory()->teacher()->create(['name' => 'ThS. Nguyễn Hoàng Nam']);
        $subject = Subject::factory()->create([
            'code' => 'IT4010',
            'name' => 'Lập trình Web',
        ]);

        $openExam = Exam::factory()->create([
            'subject_id' => $subject->id,
            'created_by' => $teacher->id,
            'total_questions' => 1,
        ]);
        $question = Question::factory()->create(['subject_id' => $subject->id]);
        Answer::factory()->correct()->create(['question_id' => $question->id, 'order' => 1]);
        $openExam->questions()->attach($question->id, ['order' => 1, 'score' => 1.0]);

        $openSession = ExamSession::factory()->ongoing()->create([
            'exam_id' => $openExam->id,
            'created_by' => $teacher->id,
            'title' => 'Đề đang mở',
        ]);

        $upcomingSession = ExamSession::factory()->upcoming()->create([
            'exam_id' => Exam::factory()->create(['subject_id' => $subject->id])->id,
            'title' => 'Đề sắp tới',
        ]);

        $expiredExam = Exam::factory()->create(['subject_id' => $subject->id]);
        $expiredTakenSession = ExamSession::factory()->expiredWindow()->create([
            'exam_id' => $expiredExam->id,
            'title' => 'Đề hết hạn nhưng sinh viên đã thi',
        ]);
        ExamResult::factory()->submitted()->create([
            'exam_session_id' => $expiredTakenSession->id,
            'exam_id' => $expiredExam->id,
            'user_id' => $student->id,
        ]);

        ExamSession::factory()->draft()->create(['title' => 'Đề nháp']);
        ExamSession::factory()->closed()->create(['title' => 'Đề đã đóng chưa thi']);
        ExamSession::factory()->privateSession()->create(['title' => 'Phòng thi riêng tư']);

        $expiredOtherExam = Exam::factory()->create(['subject_id' => $subject->id]);
        $expiredTakenByOther = ExamSession::factory()->expiredWindow()->create([
            'exam_id' => $expiredOtherExam->id,
            'title' => 'Đề hết hạn sinh viên khác thi',
        ]);
        ExamResult::factory()->submitted()->create([
            'exam_session_id' => $expiredTakenByOther->id,
            'exam_id' => $expiredOtherExam->id,
            'user_id' => $otherStudent->id,
        ]);

        $token = $student->createToken('student-auth')->plainTextToken;

        $response = $this->withToken($token)->getJson('/api/student/exams');

        $response->assertOk()
            ->assertJsonPath('status', 'success')
            ->assertJsonPath('data.pagination.total', 3)
            ->assertJsonPath('data.exams.0.id', $openSession->id)
            ->assertJsonPath('data.exams.0.availability_status', 'open')
            ->assertJsonPath('data.exams.0.questions_count', 1)
            ->assertJsonPath('data.exams.0.author_name', 'ThS. Nguyễn Hoàng Nam')
            ->assertJsonPath('data.exams.1.id', $upcomingSession->id)
            ->assertJsonPath('data.exams.1.availability_status', 'upcoming')
            ->assertJsonPath('data.exams.2.id', $expiredTakenSession->id)
            ->assertJsonPath('data.exams.2.availability_status', 'closed')
            ->assertJsonMissingPath('data.exams.0.questions');
    }

    public function test_filters_sessions_by_ongoing_upcoming_trial_and_completed_categories(): void
    {
        $this->travelTo('2026-12-10 09:00:00');
        $student = User::factory()->student('21020015')->create();
        $otherStudent = User::factory()->student('21020099')->create();

        $ongoingOfficial = ExamSession::factory()->ongoing()->official()->create();
        $upcomingOfficial = ExamSession::factory()->upcoming()->official()->create();
        $ongoingPractice = ExamSession::factory()->ongoing()->practice()->create();
        $upcomingPractice = ExamSession::factory()->upcoming()->practice()->create();
        $completedOfficial = ExamSession::factory()->ongoing()->official()->create();
        $inProgressOnly = ExamSession::factory()->ongoing()->official()->create();

        ExamResult::factory()->submitted()->create([
            'exam_session_id' => $completedOfficial->id,
            'exam_id' => $completedOfficial->exam_id,
            'user_id' => $student->id,
        ]);
        ExamResult::factory()->inProgress()->create([
            'exam_session_id' => $inProgressOnly->id,
            'exam_id' => $inProgressOnly->exam_id,
            'user_id' => $student->id,
        ]);
        ExamResult::factory()->submitted()->create([
            'exam_session_id' => $ongoingOfficial->id,
            'exam_id' => $ongoingOfficial->exam_id,
            'user_id' => $otherStudent->id,
        ]);

        $token = $student->createToken('student-auth')->plainTextToken;

        $ongoingResponse = $this->withToken($token)->getJson('/api/student/exams?filter=ongoing');
        $upcomingResponse = $this->withToken($token)->getJson('/api/student/exams?filter=upcoming');
        $trialOpenResponse = $this->withToken($token)->getJson('/api/student/exams?filter=trial&availability=open');
        $completedResponse = $this->withToken($token)->getJson('/api/student/exams?filter=completed');

        $ongoingIds = collect($ongoingResponse->json('data.exams'))->pluck('id')->all();
        $this->assertEqualsCanonicalizing(
            [$ongoingOfficial->id, $ongoingPractice->id, $completedOfficial->id, $inProgressOnly->id],
            $ongoingIds,
        );

        $upcomingIds = collect($upcomingResponse->json('data.exams'))->pluck('id')->all();
        $this->assertEqualsCanonicalizing([$upcomingOfficial->id, $upcomingPractice->id], $upcomingIds);

        $trialOpenResponse->assertOk()
            ->assertJsonCount(1, 'data.exams')
            ->assertJsonPath('data.exams.0.id', $ongoingPractice->id)
            ->assertJsonPath('data.exams.0.mode', 'practice');

        $completedResponse->assertOk()
            ->assertJsonCount(1, 'data.exams')
            ->assertJsonPath('data.exams.0.id', $completedOfficial->id);
    }

    #[DataProvider('matchingSearchKeywordProvider')]
    public function test_searches_sessions_case_insensitively_across_session_exam_subject_and_teacher_fields(
        string $keyword,
    ): void {
        $this->travelTo('2026-12-10 09:00:00');
        $student = User::factory()->student('21020015')->create();
        $teacher = User::factory()->teacher()->create(['name' => 'ThS. Nguyễn Hoàng Nam']);
        $matchingSubject = Subject::factory()->create([
            'code' => 'POL102',
            'name' => 'Triết học',
        ]);
        $otherSubject = Subject::factory()->create([
            'code' => 'MTH101',
            'name' => 'Giải tích 1',
        ]);

        $matchingExam = Exam::factory()->create([
            'subject_id' => $matchingSubject->id,
            'created_by' => $teacher->id,
            'code' => 'EXAM-WEB-99',
        ]);
        $targetSession = ExamSession::factory()->ongoing()->create([
            'exam_id' => $matchingExam->id,
            'created_by' => $teacher->id,
            'title' => 'Lập trình ứng dụng với Laravel Framework',
            'room' => 'HA5 - P.302',
            'department' => 'KHOA LÝ LUẬN CHÍNH TRỊ',
        ]);

        $otherExam = Exam::factory()->create([
            'subject_id' => $otherSubject->id,
            'code' => 'EXAM-MTH-01',
        ]);
        ExamSession::factory()->ongoing()->create([
            'exam_id' => $otherExam->id,
            'title' => 'Kiểm tra Giải tích',
            'room' => 'HB1',
            'department' => 'KHOA CƠ BẢN',
        ]);

        $token = $student->createToken('student-auth')->plainTextToken;

        $response = $this->withToken($token)->getJson('/api/student/exams?search='.urlencode($keyword));

        $response->assertOk()
            ->assertJsonCount(1, 'data.exams')
            ->assertJsonPath('data.exams.0.id', $targetSession->id);
    }

    public function test_paginates_student_exam_sessions_with_requested_page_and_per_page(): void
    {
        $this->travelTo('2026-12-10 09:00:00');
        $student = User::factory()->student('21020015')->create();
        ExamSession::factory()->ongoing()->count(7)->create();
        $token = $student->createToken('student-auth')->plainTextToken;

        $response = $this->withToken($token)->getJson('/api/student/exams?per_page=3&page=2');

        $response->assertOk()
            ->assertJsonCount(3, 'data.exams')
            ->assertJsonPath('data.pagination.current_page', 2)
            ->assertJsonPath('data.pagination.last_page', 3)
            ->assertJsonPath('data.pagination.per_page', 3)
            ->assertJsonPath('data.pagination.total', 7)
            ->assertJsonPath('data.pagination.from', 4)
            ->assertJsonPath('data.pagination.to', 6);
    }

    /**
     * @param  array<string, mixed>  $query
     */
    #[DataProvider('invalidListQueryProvider')]
    public function test_returns_422_for_invalid_exam_list_query_parameters(
        array $query,
        string $errorField,
        string $errorMessage,
    ): void {
        $student = User::factory()->student('21020015')->create();
        $token = $student->createToken('student-auth')->plainTextToken;

        $response = $this->withToken($token)->getJson('/api/student/exams?'.http_build_query($query));

        $response->assertUnprocessable()
            ->assertJsonValidationErrors([$errorField => $errorMessage]);
    }

    public function test_shows_exam_room_detail_for_open_session_and_isolates_other_students(): void
    {
        $this->travelTo('2026-12-10 09:00:00');
        $student = User::factory()->student('21020015')->create();
        $otherStudent = User::factory()->student('21020099')->create();
        $exam = Exam::factory()->create([
            'code' => 'EXAM-HA6',
            'duration' => 60,
            'pass_score' => 5.0,
            'total_questions' => 10,
        ]);
        $session = ExamSession::factory()->ongoing()->official(1)->create([
            'exam_id' => $exam->id,
            'title' => 'Lập trình Web PHP',
            'room' => 'HA6',
            'department' => 'KHOA CÔNG NGHỆ THÔNG TIN',
            'duration' => 60,
        ]);

        ExamResult::factory()->submitted()->create([
            'exam_session_id' => $session->id,
            'exam_id' => $exam->id,
            'user_id' => $otherStudent->id,
            'score' => 9.5,
        ]);

        $token = $student->createToken('student-auth')->plainTextToken;

        $response = $this->withToken($token)->getJson("/api/student/exams/{$session->id}");

        $response->assertOk()
            ->assertJsonPath('status', 'success')
            ->assertJsonPath('data.exam.id', $session->id)
            ->assertJsonPath('data.exam.exam_code', 'EXAM-HA6')
            ->assertJsonPath('data.exam.room_code', 'HA6')
            ->assertJsonPath('data.exam.availability_status', 'open')
            ->assertJsonPath('data.exam.max_attempts', 1)
            ->assertJsonPath('data.exam.attempts_used', 0)
            ->assertJsonPath('data.exam.attempts_remaining', 1)
            ->assertJsonPath('data.exam.can_start', true)
            ->assertJsonPath('data.exam.has_in_progress_attempt', false)
            ->assertJsonPath('data.exam.start_block_reason', null)
            ->assertJsonPath('data.exam.latest_attempt', null)
            ->assertJsonMissingPath('data.exam.questions');
    }

    public function test_blocks_starting_official_session_after_max_attempts_and_computes_latest_result_summary(): void
    {
        $this->travelTo('2026-12-10 09:00:00');
        $student = User::factory()->student('21020015')->create();
        $exam = Exam::factory()->create(['total_questions' => 4]);
        $questions = Question::factory()->count(4)->create(['subject_id' => $exam->subject_id]);
        foreach ($questions as $index => $question) {
            $exam->questions()->attach($question->id, ['order' => $index + 1, 'score' => 2.5]);
        }

        $session = ExamSession::factory()->ongoing()->official(1)->create([
            'exam_id' => $exam->id,
        ]);

        $result = ExamResult::factory()->submitted()->create([
            'exam_session_id' => $session->id,
            'exam_id' => $exam->id,
            'user_id' => $student->id,
            'attempt_number' => 1,
            'score' => 5.0,
            'started_at' => now()->subMinutes(30),
            'submitted_at' => now()->subMinutes(10),
        ]);

        $correctOption = Answer::factory()->correct()->create(['question_id' => $questions[0]->id]);
        $secondCorrectOption = Answer::factory()->correct()->create(['question_id' => $questions[1]->id]);
        $wrongOption = Answer::factory()->create(['question_id' => $questions[2]->id, 'is_correct' => false]);

        StudentAnswer::query()->create([
            'exam_result_id' => $result->id,
            'question_id' => $questions[0]->id,
            'answer_id' => $correctOption->id,
            'is_correct' => true,
            'score_earned' => 2.5,
        ]);
        StudentAnswer::query()->create([
            'exam_result_id' => $result->id,
            'question_id' => $questions[1]->id,
            'answer_id' => $secondCorrectOption->id,
            'is_correct' => true,
            'score_earned' => 2.5,
        ]);
        StudentAnswer::query()->create([
            'exam_result_id' => $result->id,
            'question_id' => $questions[2]->id,
            'answer_id' => $wrongOption->id,
            'is_correct' => false,
            'score_earned' => 0.0,
        ]);

        $token = $student->createToken('student-auth')->plainTextToken;

        $response = $this->withToken($token)->getJson("/api/student/exams/{$session->id}");

        $response->assertOk()
            ->assertJsonPath('data.exam.attempts_used', 1)
            ->assertJsonPath('data.exam.attempts_remaining', 0)
            ->assertJsonPath('data.exam.can_start', false)
            ->assertJsonPath('data.exam.category', 'completed')
            ->assertJsonPath('data.exam.start_block_reason', 'Bạn đã sử dụng hết số lượt làm bài cho phép.')
            ->assertJsonPath('data.exam.latest_attempt.id', $result->id)
            ->assertJsonPath('data.exam.latest_attempt.score', 5)
            ->assertJsonPath('data.exam.latest_attempt.correct_count', 2)
            ->assertJsonPath('data.exam.latest_attempt.wrong_count', 1)
            ->assertJsonPath('data.exam.latest_attempt.skip_count', 1)
            ->assertJsonPath('data.exam.latest_attempt.duration_seconds', 1200);
    }

    public function test_allows_additional_attempts_on_practice_session_and_resuming_valid_in_progress_attempt(): void
    {
        $this->travelTo('2026-12-10 09:00:00');
        $student = User::factory()->student('21020015')->create();
        $practiceSession = ExamSession::factory()->ongoing()->practice(10)->create();
        $officialSession = ExamSession::factory()->ongoing()->official(1)->create(['duration' => 60]);

        ExamResult::factory()->submitted()->create([
            'exam_session_id' => $practiceSession->id,
            'exam_id' => $practiceSession->exam_id,
            'user_id' => $student->id,
            'attempt_number' => 1,
            'score' => 7.0,
            'submitted_at' => now()->subHour(),
        ]);
        $latestPracticeResult = ExamResult::factory()->autoSubmitted()->create([
            'exam_session_id' => $practiceSession->id,
            'exam_id' => $practiceSession->exam_id,
            'user_id' => $student->id,
            'attempt_number' => 2,
            'score' => 9.0,
            'submitted_at' => now()->subMinutes(10),
        ]);

        $inProgressResult = ExamResult::factory()->inProgress()->create([
            'exam_session_id' => $officialSession->id,
            'exam_id' => $officialSession->exam_id,
            'user_id' => $student->id,
            'attempt_number' => 1,
            'started_at' => now()->subMinutes(15),
        ]);

        $token = $student->createToken('student-auth')->plainTextToken;

        $practiceResponse = $this->withToken($token)->getJson("/api/student/exams/{$practiceSession->id}");
        $officialResponse = $this->withToken($token)->getJson("/api/student/exams/{$officialSession->id}");

        $practiceResponse->assertOk()
            ->assertJsonPath('data.exam.attempts_used', 2)
            ->assertJsonPath('data.exam.attempts_remaining', 8)
            ->assertJsonPath('data.exam.can_start', true)
            ->assertJsonPath('data.exam.latest_attempt.id', $latestPracticeResult->id)
            ->assertJsonPath('data.exam.latest_attempt.status', 'auto_submitted')
            ->assertJsonPath('data.exam.latest_attempt.score', 9);

        $officialResponse->assertOk()
            ->assertJsonPath('data.exam.has_in_progress_attempt', true)
            ->assertJsonPath('data.exam.in_progress_attempt_id', $inProgressResult->id)
            ->assertJsonPath('data.exam.can_start', true)
            ->assertJsonPath('data.exam.start_block_reason', null);
    }

    public function test_blocks_starting_upcoming_session_with_clear_reason(): void
    {
        $this->travelTo('2026-12-10 09:00:00');
        $student = User::factory()->student('21020015')->create();
        $upcomingSession = ExamSession::factory()->upcoming()->create();
        $token = $student->createToken('student-auth')->plainTextToken;

        $response = $this->withToken($token)->getJson("/api/student/exams/{$upcomingSession->id}");

        $response->assertOk()
            ->assertJsonPath('data.exam.availability_status', 'upcoming')
            ->assertJsonPath('data.exam.can_start', false)
            ->assertJsonPath('data.exam.start_block_reason', 'Bài thi chưa đến thời gian mở phòng.');
    }

    public function test_returns_404_when_requesting_missing_draft_private_or_untaken_closed_session(): void
    {
        $this->travelTo('2026-12-10 09:00:00');
        $student = User::factory()->student('21020015')->create();
        $draftSession = ExamSession::factory()->draft()->create();
        $privateSession = ExamSession::factory()->privateSession()->create();
        $closedSession = ExamSession::factory()->closed()->create();
        $expiredUntakenSession = ExamSession::factory()->expiredWindow()->create();
        $token = $student->createToken('student-auth')->plainTextToken;

        $this->withToken($token)->getJson('/api/student/exams/999999')->assertNotFound();
        $this->withToken($token)->getJson("/api/student/exams/{$draftSession->id}")->assertNotFound();
        $this->withToken($token)->getJson("/api/student/exams/{$privateSession->id}")->assertNotFound();
        $this->withToken($token)->getJson("/api/student/exams/{$closedSession->id}")->assertNotFound();
        $this->withToken($token)->getJson("/api/student/exams/{$expiredUntakenSession->id}")->assertNotFound();
    }

    public function test_student_exam_seeder_is_idempotent_and_populates_visible_sessions(): void
    {
        $this->seed(StudentExamSeeder::class);
        $this->seed(StudentExamSeeder::class);

        $student = User::query()->where('email', 'sv21020015@eduquiz.vn')->firstOrFail();
        $token = $student->createToken('student-auth')->plainTextToken;

        $response = $this->withToken($token)->getJson('/api/student/exams?per_page=20');

        $response->assertOk()
            ->assertJsonPath('data.pagination.total', 7);
    }
}
