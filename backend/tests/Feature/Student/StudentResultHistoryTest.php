<?php

namespace Tests\Feature\Student;

use App\Models\Answer;
use App\Models\Exam;
use App\Models\ExamResult;
use App\Models\ExamResultQuestion;
use App\Models\ExamSession;
use App\Models\Question;
use App\Models\StudentAnswer;
use App\Models\Subject;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class StudentResultHistoryTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Provide student exam result endpoints.
     *
     * @return array<string, array{method: string, uri: string}>
     */
    public static function studentResultEndpointsProvider(): array
    {
        return [
            'list results' => ['method' => 'GET', 'uri' => '/api/student/results'],
            'show result detail' => ['method' => 'GET', 'uri' => '/api/student/results/1'],
        ];
    }

    /**
     * Provide unauthorized roles/statuses across result history endpoints.
     *
     * @return array<string, array{accountType: string, method: string, uri: string}>
     */
    public static function unauthorizedUsersProvider(): array
    {
        $cases = [];
        foreach (['teacher', 'admin', 'inactive_student'] as $accountType) {
            foreach (self::studentResultEndpointsProvider() as $label => $endpoint) {
                $cases["{$accountType} on {$label}"] = [
                    'accountType' => $accountType,
                    'method' => $endpoint['method'],
                    'uri' => $endpoint['uri'],
                ];
            }
        }

        return $cases;
    }

    /**
     * Provide invalid query parameters for listing exam history.
     *
     * @return array<string, array{query: array<string, mixed>, errorField: string}>
     */
    public static function invalidHistoryQueryProvider(): array
    {
        return [
            'invalid mode' => ['query' => ['mode' => 'unknown'], 'errorField' => 'mode'],
            'invalid score_range' => ['query' => ['score_range' => 'excellent'], 'errorField' => 'score_range'],
            'invalid from_date' => ['query' => ['from_date' => '31/02/2026'], 'errorField' => 'from_date'],
            'per_page over max' => ['query' => ['per_page' => 51], 'errorField' => 'per_page'],
        ];
    }

    #[DataProvider('studentResultEndpointsProvider')]
    public function test_returns_401_when_unauthenticated_user_requests_result_endpoint(
        string $method,
        string $uri,
    ): void {
        $this->json($method, $uri)->assertUnauthorized();
    }

    #[DataProvider('unauthorizedUsersProvider')]
    public function test_returns_403_when_non_student_or_inactive_user_requests_result_endpoint(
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

        $this->withToken($token)
            ->json($method, $uri)
            ->assertForbidden()
            ->assertJsonPath('status', 'error')
            ->assertJsonPath('message', 'Tài khoản không có quyền truy cập cổng Sinh viên.');
    }

    public function test_lists_only_completed_results_of_authenticated_student_ordered_by_newest_submission(): void
    {
        $student = User::factory()->student('21020015')->create();
        $otherStudent = User::factory()->student('21020099')->create();

        [$olderSession, $olderQuestions] = $this->createSessionWithQuestions(2, 'EXAM-OLD-01', 'CSDL SQL', 'official', 'HA5');
        [$newerSession, $newerQuestions] = $this->createSessionWithQuestions(2, 'EXAM-NEW-02', 'Lập trình Web', 'practice', 'HA6');

        $olderResult = $this->createCompletedResult(
            $olderSession,
            $student,
            $olderQuestions,
            1,
            'submitted',
            5.0,
            now()->subDays(3)->subMinutes(20),
            now()->subDays(3),
        );
        $newerResult = $this->createCompletedResult(
            $newerSession,
            $student,
            $newerQuestions,
            2,
            'auto_submitted',
            10.0,
            now()->subDay()->subMinutes(15),
            now()->subDay(),
        );

        // In-progress attempt must NOT appear in completed history
        ExamResult::factory()->inProgress()->create([
            'exam_session_id' => $olderSession->id,
            'exam_id' => $olderSession->exam_id,
            'user_id' => $student->id,
            'attempt_number' => 2,
        ]);

        // Another student's completed result must NOT appear
        $this->createCompletedResult(
            $newerSession,
            $otherStudent,
            $newerQuestions,
            1,
            'submitted',
            5.0,
            now()->subHours(5),
            now()->subHours(4),
        );

        $token = $student->createToken('student-auth')->plainTextToken;

        $response = $this->withToken($token)->getJson('/api/student/results');

        $response->assertOk()
            ->assertJsonPath('status', 'success')
            ->assertJsonPath('data.pagination.total', 2)
            ->assertJsonPath('data.results.0.id', $newerResult->id)
            ->assertJsonPath('data.results.0.mode', 'practice')
            ->assertJsonPath('data.results.0.mode_label', 'Thi thử')
            ->assertJsonPath('data.results.0.score', 10)
            ->assertJsonPath('data.results.0.correct_count', 2)
            ->assertJsonPath('data.results.0.total_questions', 2)
            ->assertJsonPath('data.results.0.duration_seconds', 900)
            ->assertJsonPath('data.results.0.status_label', 'Hết giờ (Tự nộp)')
            ->assertJsonPath('data.results.1.id', $olderResult->id)
            ->assertJsonPath('data.results.1.mode_label', 'Chính thức')
            ->assertJsonPath('data.results.1.correct_count', 1)
            ->assertJsonPath('data.results.1.status_label', 'Đạt kết quả');
    }

    public function test_filters_history_by_search_mode_score_range_and_from_date_and_paginates(): void
    {
        $student = User::factory()->student('21020015')->create();

        [$webSession, $webQuestions] = $this->createSessionWithQuestions(2, 'EXAM-WEB-10', 'Lập trình Laravel nâng cao', 'official', 'HA6');
        [$sqlSession, $sqlQuestions] = $this->createSessionWithQuestions(2, 'EXAM-SQL-20', 'Hệ quản trị SQL', 'practice', 'LAB-1');
        [$engSession, $engQuestions] = $this->createSessionWithQuestions(2, 'EXAM-ENG-30', 'Tiếng Anh CNTT', 'survey', 'TIN-2');

        $highOfficial = $this->createCompletedResult(
            $webSession,
            $student,
            $webQuestions,
            2,
            'submitted',
            9.5,
            now()->parse('2026-12-10 09:00:00'),
            now()->parse('2026-12-10 09:30:00'),
        );
        $goodPractice = $this->createCompletedResult(
            $sqlSession,
            $student,
            $sqlQuestions,
            2,
            'submitted',
            8.5,
            now()->parse('2026-12-08 09:00:00'),
            now()->parse('2026-12-08 09:20:00'),
        );
        $failSurvey = $this->createCompletedResult(
            $engSession,
            $student,
            $engQuestions,
            0,
            'submitted',
            3.5,
            now()->parse('2026-12-01 09:00:00'),
            now()->parse('2026-12-01 09:10:00'),
        );

        $token = $student->createToken('student-auth')->plainTextToken;

        $this->withToken($token)
            ->getJson('/api/student/results?search=laravel')
            ->assertOk()
            ->assertJsonCount(1, 'data.results')
            ->assertJsonPath('data.results.0.id', $highOfficial->id);

        $this->withToken($token)
            ->getJson('/api/student/results?mode=practice')
            ->assertOk()
            ->assertJsonCount(1, 'data.results')
            ->assertJsonPath('data.results.0.id', $goodPractice->id);

        $this->withToken($token)
            ->getJson('/api/student/results?score_range=high')
            ->assertOk()
            ->assertJsonCount(1, 'data.results')
            ->assertJsonPath('data.results.0.id', $highOfficial->id);

        $this->withToken($token)
            ->getJson('/api/student/results?score_range=fail')
            ->assertOk()
            ->assertJsonCount(1, 'data.results')
            ->assertJsonPath('data.results.0.id', $failSurvey->id)
            ->assertJsonPath('data.results.0.is_passed', false)
            ->assertJsonPath('data.results.0.status_label', 'Chưa đạt');

        $this->withToken($token)
            ->getJson('/api/student/results?from_date='.urlencode('08/12/2026'))
            ->assertOk()
            ->assertJsonPath('data.pagination.total', 2);

        $this->withToken($token)
            ->getJson('/api/student/results?per_page=2&page=2')
            ->assertOk()
            ->assertJsonCount(1, 'data.results')
            ->assertJsonPath('data.pagination.current_page', 2)
            ->assertJsonPath('data.pagination.last_page', 2)
            ->assertJsonPath('data.results.0.id', $failSurvey->id);
    }

    /**
     * @param  array<string, mixed>  $query
     */
    #[DataProvider('invalidHistoryQueryProvider')]
    public function test_returns_422_for_invalid_history_query_parameters(
        array $query,
        string $errorField,
    ): void {
        $student = User::factory()->student('21020015')->create();
        $token = $student->createToken('student-auth')->plainTextToken;

        $this->withToken($token)
            ->getJson('/api/student/results?'.http_build_query($query))
            ->assertUnprocessable()
            ->assertJsonValidationErrors([$errorField]);
    }

    public function test_shows_detailed_result_for_owner_and_blocks_other_students_or_in_progress(): void
    {
        $student = User::factory()->student('21020015')->create(['name' => 'Nguyễn Minh Tiến']);
        $otherStudent = User::factory()->student('21020099')->create();

        [$session, $questions] = $this->createSessionWithQuestions(2, 'EXAM-REV-01', 'Giải thuật', 'official', 'HA3', [
            'allow_review_questions' => true,
            'allow_review_solutions' => false,
        ]);

        $completedResult = $this->createCompletedResult(
            $session,
            $student,
            $questions,
            1,
            'submitted',
            5.0,
            now()->subMinutes(25),
            now()->subMinutes(5),
        );

        $inProgressResult = ExamResult::factory()->inProgress()->create([
            'exam_session_id' => $session->id,
            'exam_id' => $session->exam_id,
            'user_id' => $student->id,
            'attempt_number' => 2,
        ]);

        $token = $student->createToken('student-auth')->plainTextToken;
        $otherToken = $otherStudent->createToken('other-auth')->plainTextToken;

        $detailResponse = $this->withToken($token)->getJson("/api/student/results/{$completedResult->id}");
        $detailResponse->assertOk()
            ->assertJsonPath('status', 'success')
            ->assertJsonPath('data.result.attempt_id', $completedResult->id)
            ->assertJsonPath('data.result.candidate_name', 'Nguyễn Minh Tiến')
            ->assertJsonPath('data.result.candidate_code', '21020015')
            ->assertJsonPath('data.result.score', 5)
            ->assertJsonPath('data.result.correct_count', 1)
            ->assertJsonPath('data.result.wrong_count', 1)
            ->assertJsonPath('data.result.allow_review_solutions', false)
            ->assertJsonCount(2, 'data.result.questions')
            ->assertJsonMissingPath('data.result.questions.0.explanation')
            ->assertJsonMissingPath('data.result.questions.0.options.0.is_correct');

        $this->withToken($student->createToken('student-2')->plainTextToken)
            ->getJson("/api/student/results/{$inProgressResult->id}")
            ->assertStatus(409)
            ->assertJsonPath('error_code', 'ResultNotReady');

        $this->app['auth']->forgetGuards();
        $this->withToken($otherToken)
            ->getJson("/api/student/results/{$completedResult->id}")
            ->assertForbidden()
            ->assertJsonPath('error_code', 'ForbiddenAttempt');

        $this->app['auth']->forgetGuards();
        $this->withToken($token)
            ->getJson('/api/student/results/999999')
            ->assertNotFound()
            ->assertJsonPath('error_code', 'NotFound');
    }

    /**
     * Create an exam session with N single-choice questions.
     *
     * @param  array<string, mixed>  $sessionOverrides
     * @return array{0: ExamSession, 1: array<int, array{question: Question, correct: Answer, wrong: Answer, option_ids: array<int, int>}>}
     */
    private function createSessionWithQuestions(
        int $count,
        string $examCode,
        string $title,
        string $sessionType,
        string $room,
        array $sessionOverrides = [],
    ): array {
        $subject = Subject::factory()->create();
        $exam = Exam::factory()->create([
            'subject_id' => $subject->id,
            'code' => $examCode,
            'title' => $title,
            'total_questions' => $count,
            'pass_score' => 5.00,
        ]);

        $questions = [];
        for ($i = 1; $i <= $count; $i++) {
            $question = Question::factory()->create([
                'subject_id' => $subject->id,
                'explanation' => "Giải thích câu {$i}",
            ]);
            $correct = Answer::factory()->correct()->create(['question_id' => $question->id, 'order' => 1]);
            $wrong = Answer::factory()->create(['question_id' => $question->id, 'is_correct' => false, 'order' => 2]);
            $exam->questions()->attach($question->id, ['order' => $i, 'score' => 10 / max(1, $count)]);

            $questions[] = [
                'question' => $question,
                'correct' => $correct,
                'wrong' => $wrong,
                'option_ids' => [$correct->id, $wrong->id],
            ];
        }

        $session = ExamSession::factory()->ongoing()->create(array_merge([
            'exam_id' => $exam->id,
            'title' => $title,
            'room' => $room,
            'session_type' => $sessionType,
        ], $sessionOverrides));

        return [$session, $questions];
    }

    /**
     * Create a completed ExamResult with question snapshots and graded answers.
     *
     * @param  array<int, array{question: Question, correct: Answer, wrong: Answer, option_ids: array<int, int>}>  $questions
     */
    private function createCompletedResult(
        ExamSession $session,
        User $student,
        array $questions,
        int $correctTarget,
        string $status,
        float $score,
        CarbonInterface $startedAt,
        CarbonInterface $submittedAt,
    ): ExamResult {
        $result = ExamResult::factory()->create([
            'exam_session_id' => $session->id,
            'exam_id' => $session->exam_id,
            'user_id' => $student->id,
            'attempt_number' => 1,
            'status' => $status,
            'score' => $score,
            'started_at' => $startedAt,
            'submitted_at' => $submittedAt,
        ]);

        foreach ($questions as $idx => $qData) {
            ExamResultQuestion::query()->create([
                'exam_result_id' => $result->id,
                'question_id' => $qData['question']->id,
                'score' => 10 / max(1, count($questions)),
                'order' => $idx + 1,
                'shuffled_answer_ids' => $qData['option_ids'],
            ]);

            $isCorrect = $idx < $correctTarget;
            StudentAnswer::query()->create([
                'exam_result_id' => $result->id,
                'question_id' => $qData['question']->id,
                'answer_id' => $isCorrect ? $qData['correct']->id : $qData['wrong']->id,
                'is_correct' => $isCorrect,
                'score_earned' => $isCorrect ? (10 / max(1, count($questions))) : 0.0,
            ]);
        }

        return $result;
    }
}
