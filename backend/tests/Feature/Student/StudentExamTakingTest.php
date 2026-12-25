<?php

namespace Tests\Feature\Student;

use App\Models\Answer;
use App\Models\Exam;
use App\Models\ExamCriterion;
use App\Models\ExamResult;
use App\Models\ExamSession;
use App\Models\Question;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class StudentExamTakingTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Provide all exam-taking API endpoints.
     *
     * @return array<string, array{method: string, uri: string, payload: array<string, mixed>}>
     */
    public static function examTakingEndpointsProvider(): array
    {
        return [
            'start attempt' => ['method' => 'POST', 'uri' => '/api/student/exams/1/start', 'payload' => []],
            'get attempt' => ['method' => 'GET', 'uri' => '/api/exam-attempts/1', 'payload' => []],
            'save answer' => ['method' => 'POST', 'uri' => '/api/answers', 'payload' => ['question_id' => 1, 'option_id' => 1]],
            'bookmark question' => ['method' => 'POST', 'uri' => '/api/questions/bookmark', 'payload' => ['question_id' => 1]],
            'submit attempt' => ['method' => 'POST', 'uri' => '/api/exam-attempts/1/submit', 'payload' => []],
        ];
    }

    /**
     * Provide unauthorized account roles/statuses across all exam-taking endpoints.
     *
     * @return array<string, array{accountType: string, method: string, uri: string, payload: array<string, mixed>}>
     */
    public static function unauthorizedAccountsProvider(): array
    {
        $cases = [];
        $accountTypes = ['teacher', 'admin', 'inactive_student'];

        foreach ($accountTypes as $accountType) {
            foreach (self::examTakingEndpointsProvider() as $label => $endpoint) {
                $cases["{$accountType} on {$label}"] = [
                    'accountType' => $accountType,
                    'method' => $endpoint['method'],
                    'uri' => $endpoint['uri'],
                    'payload' => $endpoint['payload'],
                ];
            }
        }

        return $cases;
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    #[DataProvider('examTakingEndpointsProvider')]
    public function test_returns_401_when_unauthenticated_user_calls_exam_taking_endpoint(
        string $method,
        string $uri,
        array $payload,
    ): void {
        $response = $this->json($method, $uri, $payload);

        $response->assertUnauthorized();
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    #[DataProvider('unauthorizedAccountsProvider')]
    public function test_returns_403_when_non_student_or_inactive_student_calls_exam_taking_endpoint(
        string $accountType,
        string $method,
        string $uri,
        array $payload,
    ): void {
        $user = match ($accountType) {
            'teacher' => User::factory()->teacher()->create(),
            'admin' => User::factory()->create(['role' => 'admin', 'student_code' => null]),
            default => User::factory()->student('21020088')->inactive()->create(),
        };
        $token = $user->createToken('test-token')->plainTextToken;

        $response = $this->withToken($token)->json($method, $uri, $payload);

        $response->assertForbidden()
            ->assertJsonPath('status', 'error')
            ->assertJsonPath('message', 'Tài khoản không có quyền truy cập cổng Sinh viên.');
    }

    public function test_starts_new_attempt_without_leaking_answer_keys_or_explanations_and_resumes_existing_attempt(): void
    {
        $this->travelTo('2026-12-12 09:00:00');
        $student = User::factory()->student('21020015')->create();
        [$session, $questions] = $this->createOpenSessionWithQuestions(4, 60);
        $token = $student->createToken('student-auth')->plainTextToken;

        $startResponse = $this->withToken($token)->postJson("/api/student/exams/{$session->id}/start");

        $startResponse->assertCreated()
            ->assertJsonPath('status', 'success')
            ->assertJsonPath('data.resumed', false)
            ->assertJsonPath('data.attempt.exam_session_id', $session->id)
            ->assertJsonPath('data.attempt.total_questions', 4)
            ->assertJsonPath('data.attempt.answered_count', 0)
            ->assertJsonPath('data.attempt.flagged_count', 0)
            ->assertJsonPath('data.attempt.remaining_seconds', 3600)
            ->assertJsonMissingPath('data.attempt.questions.0.explanation')
            ->assertJsonMissingPath('data.attempt.questions.0.options.0.is_correct');

        $attemptId = (int) $startResponse->json('data.attempt.attempt_id');
        $firstQuestionId = (int) $startResponse->json('data.attempt.questions.0.question_id');
        $firstOptionId = (int) $startResponse->json('data.attempt.questions.0.options.0.id');

        $this->withToken($token)->postJson('/api/answers', [
            'attempt_id' => $attemptId,
            'question_id' => $firstQuestionId,
            'option_id' => $firstOptionId,
        ])->assertOk();

        $this->withToken($token)->postJson('/api/questions/bookmark', [
            'attempt_id' => $attemptId,
            'question_id' => $firstQuestionId,
        ])->assertOk();

        $this->travel(5)->minutes();

        $resumeResponse = $this->withToken($token)->postJson("/api/student/exams/{$session->id}/start");
        $resumeResponse->assertOk()
            ->assertJsonPath('data.resumed', true)
            ->assertJsonPath('data.attempt.attempt_id', $attemptId)
            ->assertJsonPath('data.attempt.answered_count', 1)
            ->assertJsonPath('data.attempt.flagged_count', 1)
            ->assertJsonPath('data.attempt.remaining_seconds', 3300)
            ->assertJsonPath('data.attempt.questions.0.selected_option_id', $firstOptionId)
            ->assertJsonPath('data.attempt.questions.0.is_flagged', true);

        $takeResponse = $this->withToken($token)->getJson("/api/exam-attempts/{$attemptId}");
        $takeResponse->assertOk()
            ->assertJsonPath('data.attempt.attempt_id', $attemptId)
            ->assertJsonCount(count($questions), 'data.attempt.questions');
    }

    public function test_generates_questions_from_exam_criteria_when_no_fixed_questions_are_attached(): void
    {
        $this->travelTo('2026-12-12 09:00:00');
        $student = User::factory()->student('21020015')->create();
        $subject = Subject::factory()->create();
        $exam = Exam::factory()->create([
            'subject_id' => $subject->id,
            'total_questions' => 3,
        ]);

        $easyQuestions = Question::factory()->count(3)->create([
            'subject_id' => $subject->id,
            'difficulty' => 'easy',
            'status' => 'active',
        ]);
        foreach ($easyQuestions as $q) {
            Answer::factory()->correct()->create(['question_id' => $q->id, 'order' => 1]);
            Answer::factory()->create(['question_id' => $q->id, 'is_correct' => false, 'order' => 2]);
        }

        ExamCriterion::query()->create([
            'exam_id' => $exam->id,
            'chapter_id' => null,
            'difficulty' => 'easy',
            'quantity' => 2,
            'score_per_question' => 5.0,
        ]);

        $session = ExamSession::factory()->ongoing()->official(1)->create([
            'exam_id' => $exam->id,
        ]);
        $token = $student->createToken('student-auth')->plainTextToken;

        $response = $this->withToken($token)->postJson("/api/student/exams/{$session->id}/start");

        $response->assertCreated()
            ->assertJsonPath('data.attempt.total_questions', 2);
    }

    public function test_blocks_starting_attempt_when_session_upcoming_closed_wrong_access_code_or_max_attempts_reached(): void
    {
        $this->travelTo('2026-12-12 09:00:00');
        $student = User::factory()->student('21020015')->create();
        $token = $student->createToken('student-auth')->plainTextToken;

        $upcomingSession = ExamSession::factory()->upcoming()->create();
        $closedSession = ExamSession::factory()->closed()->create();
        [$protectedSession] = $this->createOpenSessionWithQuestions(2, 30, ['access_code' => 'HUCE2026', 'max_attempts' => 1]);

        $this->withToken($token)
            ->postJson("/api/student/exams/{$upcomingSession->id}/start")
            ->assertStatus(409)
            ->assertJsonPath('error_code', 'SessionNotOpen');

        $this->withToken($token)
            ->postJson("/api/student/exams/{$closedSession->id}/start")
            ->assertStatus(409)
            ->assertJsonPath('error_code', 'SessionClosed');

        $this->withToken($token)
            ->postJson("/api/student/exams/{$protectedSession->id}/start", ['access_code' => 'WRONG'])
            ->assertUnprocessable()
            ->assertJsonPath('error_code', 'InvalidAccessCode');

        $started = $this->withToken($token)
            ->postJson("/api/student/exams/{$protectedSession->id}/start", ['access_code' => 'HUCE2026'])
            ->assertCreated();

        $attemptId = (int) $started->json('data.attempt.attempt_id');
        $this->withToken($token)
            ->postJson("/api/exam-attempts/{$attemptId}/submit", ['force_submit' => true])
            ->assertOk();

        $this->withToken($token)
            ->postJson("/api/student/exams/{$protectedSession->id}/start", ['access_code' => 'HUCE2026'])
            ->assertStatus(409)
            ->assertJsonPath('error_code', 'MaxAttemptsReached');
    }

    public function test_saves_updates_and_validates_student_answers_via_post_api_answers(): void
    {
        $this->travelTo('2026-12-12 09:00:00');
        $student = User::factory()->student('21020015')->create();
        $otherStudent = User::factory()->student('21020099')->create();
        [$session, $questions] = $this->createOpenSessionWithQuestions(2, 45);
        $unrelatedQuestion = Question::factory()->create();
        $unrelatedAnswer = Answer::factory()->create(['question_id' => $unrelatedQuestion->id]);

        $token = $student->createToken('student-auth')->plainTextToken;
        $otherToken = $otherStudent->createToken('other-auth')->plainTextToken;

        $started = $this->withToken($token)->postJson("/api/student/exams/{$session->id}/start");
        $attemptId = (int) $started->json('data.attempt.attempt_id');

        $targetQuestion = $questions[0];
        $firstOption = $targetQuestion['answers'][0];
        $secondOption = $targetQuestion['answers'][1];

        // Omitting attempt_id resolves active session via ExamService::getExamSession(studentId)
        $saveResponse = $this->withToken($token)->postJson('/api/answers', [
            'question_id' => $targetQuestion['question']->id,
            'option_id' => $firstOption->id,
        ]);

        $saveResponse->assertOk()
            ->assertJsonPath('status', 'success')
            ->assertJsonPath('data.attempt_id', $attemptId)
            ->assertJsonPath('data.question_id', $targetQuestion['question']->id)
            ->assertJsonPath('data.option_id', $firstOption->id)
            ->assertJsonPath('data.answered_count', 1);

        // Changing selected option updates existing row without duplicating student_answers
        $this->withToken($token)->postJson('/api/answers', [
            'attempt_id' => $attemptId,
            'question_id' => $targetQuestion['question']->id,
            'option_id' => $secondOption->id,
        ])->assertOk()
            ->assertJsonPath('data.option_id', $secondOption->id)
            ->assertJsonPath('data.answered_count', 1);

        $this->assertDatabaseCount('student_answers', 1);
        $this->assertDatabaseHas('student_answers', [
            'exam_result_id' => $attemptId,
            'question_id' => $targetQuestion['question']->id,
            'answer_id' => $secondOption->id,
        ]);

        // Unrelated question or option is rejected with 422
        $this->withToken($token)->postJson('/api/answers', [
            'attempt_id' => $attemptId,
            'question_id' => $unrelatedQuestion->id,
            'option_id' => $unrelatedAnswer->id,
        ])->assertUnprocessable()
            ->assertJsonPath('error_code', 'InvalidQuestion');

        $this->withToken($token)->postJson('/api/answers', [
            'attempt_id' => $attemptId,
            'question_id' => $targetQuestion['question']->id,
            'option_id' => $unrelatedAnswer->id,
        ])->assertUnprocessable()
            ->assertJsonPath('error_code', 'InvalidOption');

        // Another student cannot write to this attempt_id
        $this->app['auth']->forgetGuards();
        $this->withToken($otherToken)->postJson('/api/answers', [
            'attempt_id' => $attemptId,
            'question_id' => $targetQuestion['question']->id,
            'option_id' => $firstOption->id,
        ])->assertForbidden()
            ->assertJsonPath('error_code', 'ForbiddenAttempt');
    }

    public function test_returns_time_out_error_and_auto_submits_when_selecting_answer_after_deadline(): void
    {
        $this->travelTo('2026-12-12 09:00:00');
        $student = User::factory()->student('21020015')->create();
        [$session, $questions] = $this->createOpenSessionWithQuestions(2, 30);
        $token = $student->createToken('student-auth')->plainTextToken;

        $started = $this->withToken($token)->postJson("/api/student/exams/{$session->id}/start");
        $attemptId = (int) $started->json('data.attempt.attempt_id');

        // Save 1 correct answer before timeout (1/2 = 5.0 points)
        $this->withToken($token)->postJson('/api/answers', [
            'attempt_id' => $attemptId,
            'question_id' => $questions[0]['question']->id,
            'option_id' => $questions[0]['correct']->id,
        ])->assertOk();

        // Advance past 30-minute duration
        $this->travel(31)->minutes();

        $lateResponse = $this->withToken($token)->postJson('/api/answers', [
            'attempt_id' => $attemptId,
            'question_id' => $questions[1]['question']->id,
            'option_id' => $questions[1]['correct']->id,
        ]);

        $lateResponse->assertStatus(409)
            ->assertJsonPath('status', 'error')
            ->assertJsonPath('error_code', 'Time Out')
            ->assertJsonPath('data.status', 'auto_submitted')
            ->assertJsonPath('data.score', 5);

        $this->assertDatabaseHas('exam_results', [
            'id' => $attemptId,
            'status' => 'auto_submitted',
            'score' => 5.00,
        ]);
    }

    public function test_toggles_question_bookmark_and_returns_timeout_when_expired(): void
    {
        $this->travelTo('2026-12-12 09:00:00');
        $student = User::factory()->student('21020015')->create();
        [$session, $questions] = $this->createOpenSessionWithQuestions(2, 20);
        $token = $student->createToken('student-auth')->plainTextToken;

        $started = $this->withToken($token)->postJson("/api/student/exams/{$session->id}/start");
        $attemptId = (int) $started->json('data.attempt.attempt_id');
        $questionId = $questions[0]['question']->id;

        $flagOn = $this->withToken($token)->postJson('/api/questions/bookmark', [
            'question_id' => $questionId,
        ]);
        $flagOn->assertOk()
            ->assertJsonPath('data.attempt_id', $attemptId)
            ->assertJsonPath('data.question_id', $questionId)
            ->assertJsonPath('data.is_flagged', true)
            ->assertJsonPath('data.flagged_count', 1);

        $flagOff = $this->withToken($token)->postJson('/api/questions/bookmark', [
            'attempt_id' => $attemptId,
            'question_id' => $questionId,
        ]);
        $flagOff->assertOk()
            ->assertJsonPath('data.is_flagged', false)
            ->assertJsonPath('data.flagged_count', 0);

        $this->travel(21)->minutes();

        $expiredBookmark = $this->withToken($token)->postJson('/api/questions/bookmark', [
            'attempt_id' => $attemptId,
            'question_id' => $questionId,
        ]);
        $expiredBookmark->assertStatus(409)
            ->assertJsonPath('error_code', 'TimeOut')
            ->assertJsonPath('data.status', 'auto_submitted');
    }

    public function test_prompts_confirmation_on_unanswered_questions_and_grades_accurately_on_force_submit(): void
    {
        $this->travelTo('2026-12-12 09:00:00');
        $student = User::factory()->student('21020015')->create(['name' => 'Nguyễn Minh Tiến']);
        [$session, $questions] = $this->createOpenSessionWithQuestions(4, 60);
        $token = $student->createToken('student-auth')->plainTextToken;

        $started = $this->withToken($token)->postJson("/api/student/exams/{$session->id}/start");
        $attemptId = (int) $started->json('data.attempt.attempt_id');

        // Q1: correct, Q2: correct, Q3: wrong, Q4: unanswered -> expected score 5.0 / 10
        $this->withToken($token)->postJson('/api/answers', [
            'attempt_id' => $attemptId,
            'question_id' => $questions[0]['question']->id,
            'option_id' => $questions[0]['correct']->id,
        ])->assertOk();

        $this->withToken($token)->postJson('/api/answers', [
            'attempt_id' => $attemptId,
            'question_id' => $questions[1]['question']->id,
            'option_id' => $questions[1]['correct']->id,
        ])->assertOk();

        $this->withToken($token)->postJson('/api/answers', [
            'attempt_id' => $attemptId,
            'question_id' => $questions[2]['question']->id,
            'option_id' => $questions[2]['wrong']->id,
        ])->assertOk();

        $this->travel(12)->minutes();

        // First submit without force_submit triggers Sequence Diagram 3 unanswered branch
        $promptResponse = $this->withToken($token)->postJson("/api/exam-attempts/{$attemptId}/submit");
        $promptResponse->assertStatus(409)
            ->assertJsonPath('error_code', 'UnansweredQuestions')
            ->assertJsonPath('message', 'Thông báo: còn câu hỏi chưa làm, bạn có muốn nộp bài không ?')
            ->assertJsonPath('data.unanswered_count', 1);

        // Confirming with force_submit = true grades and finalizes the attempt
        $submitResponse = $this->withToken($token)->postJson("/api/exam-attempts/{$attemptId}/submit", [
            'force_submit' => true,
        ]);

        $submitResponse->assertOk()
            ->assertJsonPath('status', 'success')
            ->assertJsonPath('message', 'Thông báo nộp bài thi thành công')
            ->assertJsonPath('data.result.attempt_id', $attemptId)
            ->assertJsonPath('data.result.status', 'submitted')
            ->assertJsonPath('data.result.score', 5)
            ->assertJsonPath('data.result.correct_count', 2)
            ->assertJsonPath('data.result.wrong_count', 1)
            ->assertJsonPath('data.result.skip_count', 1)
            ->assertJsonPath('data.result.duration_seconds', 720)
            ->assertJsonCount(4, 'data.result.questions');

        $this->assertDatabaseHas('exam_results', [
            'id' => $attemptId,
            'status' => 'submitted',
            'score' => 5.00,
        ]);
    }

    public function test_submits_without_force_flag_when_all_questions_are_answered_and_respects_solution_visibility(): void
    {
        $this->travelTo('2026-12-12 09:00:00');
        $student = User::factory()->student('21020015')->create();
        [$session, $questions] = $this->createOpenSessionWithQuestions(2, 45, [
            'allow_review_questions' => true,
            'allow_review_solutions' => false,
        ]);
        $token = $student->createToken('student-auth')->plainTextToken;

        $started = $this->withToken($token)->postJson("/api/student/exams/{$session->id}/start");
        $attemptId = (int) $started->json('data.attempt.attempt_id');

        foreach ($questions as $qData) {
            $this->withToken($token)->postJson('/api/answers', [
                'attempt_id' => $attemptId,
                'question_id' => $qData['question']->id,
                'option_id' => $qData['correct']->id,
            ])->assertOk();
        }

        $submitResponse = $this->withToken($token)->postJson("/api/exam-attempts/{$attemptId}/submit");

        $submitResponse->assertOk()
            ->assertJsonPath('data.result.score', 10)
            ->assertJsonPath('data.result.correct_count', 2)
            ->assertJsonPath('data.result.allow_review_solutions', false)
            ->assertJsonMissingPath('data.result.questions.0.explanation')
            ->assertJsonMissingPath('data.result.questions.0.options.0.is_correct');

        // Re-submitting an already completed attempt is idempotent
        $secondSubmit = $this->withToken($token)->postJson("/api/exam-attempts/{$attemptId}/submit");
        $secondSubmit->assertOk()
            ->assertJsonPath('data.result.attempt_id', $attemptId)
            ->assertJsonPath('data.result.score', 10);

        $this->assertSame(1, ExamResult::query()->count());
    }

    public function test_merges_pending_answers_payload_during_submit_and_grades_accurately(): void
    {
        $this->travelTo('2026-12-12 09:00:00');
        $student = User::factory()->student('21020015')->create();
        [$session, $questions] = $this->createOpenSessionWithQuestions(3, 45);
        $token = $student->createToken('student-auth')->plainTextToken;

        $started = $this->withToken($token)->postJson("/api/student/exams/{$session->id}/start");
        $attemptId = (int) $started->json('data.attempt.attempt_id');

        // Q1 initially saved as wrong via POST /api/answers, Q2 and Q3 buffered locally
        $this->withToken($token)->postJson('/api/answers', [
            'attempt_id' => $attemptId,
            'question_id' => $questions[0]['question']->id,
            'option_id' => $questions[0]['wrong']->id,
        ])->assertOk();

        // Submit overrides Q1 to correct and batch-inserts Q2 (correct) & Q3 (wrong)
        $submitResponse = $this->withToken($token)->postJson("/api/exam-attempts/{$attemptId}/submit", [
            'answers' => [
                ['question_id' => $questions[0]['question']->id, 'option_id' => $questions[0]['correct']->id],
                ['question_id' => $questions[1]['question']->id, 'option_id' => $questions[1]['correct']->id],
                ['question_id' => $questions[2]['question']->id, 'option_id' => $questions[2]['wrong']->id],
            ],
        ]);

        $submitResponse->assertOk()
            ->assertJsonPath('data.result.status', 'submitted')
            ->assertJsonPath('data.result.correct_count', 2)
            ->assertJsonPath('data.result.wrong_count', 1)
            ->assertJsonPath('data.result.skip_count', 0)
            ->assertJsonPath('data.result.score', 6.67);

        $this->assertDatabaseHas('student_answers', [
            'exam_result_id' => $attemptId,
            'question_id' => $questions[0]['question']->id,
            'answer_id' => $questions[0]['correct']->id,
            'is_correct' => true,
        ]);
        $this->assertDatabaseHas('student_answers', [
            'exam_result_id' => $attemptId,
            'question_id' => $questions[1]['question']->id,
            'answer_id' => $questions[1]['correct']->id,
            'is_correct' => true,
        ]);
    }

    /**
     * Create an open published exam session with N single-choice questions (1 correct + 3 wrong options each).
     *
     * @param  array<string, mixed>  $sessionOverrides
     * @return array{0: ExamSession, 1: array<int, array{question: Question, correct: Answer, wrong: Answer, answers: array<int, Answer>}>}
     */
    private function createOpenSessionWithQuestions(
        int $questionCount = 4,
        int $durationMinutes = 60,
        array $sessionOverrides = [],
    ): array {
        $subject = Subject::factory()->create();
        $exam = Exam::factory()->create([
            'subject_id' => $subject->id,
            'duration' => $durationMinutes,
            'total_questions' => $questionCount,
        ]);

        $scorePerQuestion = round(10 / max(1, $questionCount), 2);
        $questions = [];

        for ($i = 1; $i <= $questionCount; $i++) {
            $question = Question::factory()->create([
                'subject_id' => $subject->id,
                'explanation' => "Lời giải câu {$i}",
                'status' => 'active',
            ]);

            $correct = Answer::factory()->correct()->create([
                'question_id' => $question->id,
                'content' => "Đáp án đúng câu {$i}",
                'order' => 1,
            ]);
            $wrong1 = Answer::factory()->create([
                'question_id' => $question->id,
                'content' => "Đáp án sai 1 câu {$i}",
                'is_correct' => false,
                'order' => 2,
            ]);
            $wrong2 = Answer::factory()->create([
                'question_id' => $question->id,
                'content' => "Đáp án sai 2 câu {$i}",
                'is_correct' => false,
                'order' => 3,
            ]);
            $wrong3 = Answer::factory()->create([
                'question_id' => $question->id,
                'content' => "Đáp án sai 3 câu {$i}",
                'is_correct' => false,
                'order' => 4,
            ]);

            $exam->questions()->attach($question->id, [
                'order' => $i,
                'score' => $scorePerQuestion,
            ]);

            $questions[] = [
                'question' => $question,
                'correct' => $correct,
                'wrong' => $wrong1,
                'answers' => [$correct, $wrong1, $wrong2, $wrong3],
            ];
        }

        $session = ExamSession::factory()->ongoing()->official(1)->create(array_merge([
            'exam_id' => $exam->id,
            'duration' => $durationMinutes,
            'shuffle_questions' => false,
            'shuffle_answers' => true,
        ], $sessionOverrides));

        return [$session, $questions];
    }
}
