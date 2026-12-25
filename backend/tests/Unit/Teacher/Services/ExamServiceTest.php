<?php

namespace Tests\Unit\Teacher\Services;

use App\Exceptions\ExamDomainException;
use App\Models\ExamResult;
use App\Models\ExamSession;
use App\Models\User;
use App\Repositories\Contracts\ExamResultRepositoryInterface;
use App\Repositories\Contracts\ExamSessionRepositoryInterface;
use App\Repositories\Contracts\StudentAnswerRepositoryInterface;
use App\Services\StudentExamService;
use App\Services\SubmissionService;
use Carbon\Carbon;
use Mockery;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ExamServiceTest extends TestCase
{
    public function test_returns_404_when_starting_nonexistent_exam_session(): void
    {
        $student = $this->makeStudent(10);

        $sessionRepo = $this->mock(ExamSessionRepositoryInterface::class);
        $resultRepo = $this->mock(ExamResultRepositoryInterface::class);
        $answerRepo = $this->mock(StudentAnswerRepositoryInterface::class);
        $submissionService = $this->mock(SubmissionService::class);

        $sessionRepo->shouldReceive('findPublicForAttemptStart')
            ->once()
            ->with(999)
            ->andReturnNull();
        $resultRepo->shouldNotReceive('findInProgressForStudentInSession');
        $resultRepo->shouldNotReceive('create');

        $service = new StudentExamService($sessionRepo, $resultRepo, $answerRepo, $submissionService);

        try {
            $service->startAttempt($student, 999);
            $this->fail('Expected ExamDomainException 404 when exam session does not exist.');
        } catch (ExamDomainException $exception) {
            $this->assertSame(404, $exception->statusCode);
            $this->assertSame('NotFound', $exception->errorCode);
        }
    }

    public function test_resumes_active_in_progress_attempt_without_creating_new_attempt(): void
    {
        $now = Carbon::parse('2026-12-15 09:20:00');
        $student = $this->makeStudent(10);
        $session = $this->makeOpenSession(5);

        $existingAttempt = new ExamResult([
            'exam_session_id' => 5,
            'user_id' => 10,
            'status' => 'in_progress',
            'started_at' => Carbon::parse('2026-12-15 09:00:00'),
        ]);
        $existingAttempt->id = 33;

        $sessionRepo = $this->mock(ExamSessionRepositoryInterface::class);
        $resultRepo = $this->mock(ExamResultRepositoryInterface::class);
        $answerRepo = $this->mock(StudentAnswerRepositoryInterface::class);
        $submissionService = $this->mock(SubmissionService::class);

        $sessionRepo->shouldReceive('findPublicForAttemptStart')->once()->with(5)->andReturn($session);
        $resultRepo->shouldReceive('findInProgressForStudentInSession')->once()->with(5, 10)->andReturn($existingAttempt);
        $resultRepo->shouldReceive('findWithQuestionsAndAnswers')->once()->with(33)->andReturn($existingAttempt);
        $resultRepo->shouldNotReceive('create');
        $submissionService->shouldNotReceive('autoSubmitAttempt');

        $service = new StudentExamService($sessionRepo, $resultRepo, $answerRepo, $submissionService);

        $started = $service->startAttempt($student, 5, null, null, null, $now);

        $this->assertTrue($started['resumed']);
        $this->assertSame($existingAttempt, $started['attempt']);
    }

    public function test_rejects_start_with_409_when_session_is_upcoming(): void
    {
        $now = Carbon::parse('2026-12-15 08:00:00');
        $student = $this->makeStudent(10);
        $session = $this->makeOpenSession(5, [
            'start_time' => Carbon::parse('2026-12-15 09:00:00'),
            'end_time' => Carbon::parse('2026-12-15 11:00:00'),
        ]);

        $sessionRepo = $this->mock(ExamSessionRepositoryInterface::class);
        $resultRepo = $this->mock(ExamResultRepositoryInterface::class);
        $answerRepo = $this->mock(StudentAnswerRepositoryInterface::class);
        $submissionService = $this->mock(SubmissionService::class);

        $sessionRepo->shouldReceive('findPublicForAttemptStart')->once()->with(5)->andReturn($session);
        $resultRepo->shouldNotReceive('findInProgressForStudentInSession');
        $resultRepo->shouldNotReceive('countForStudentInSession');

        $service = new StudentExamService($sessionRepo, $resultRepo, $answerRepo, $submissionService);

        try {
            $service->startAttempt($student, 5, null, null, null, $now);
            $this->fail('Expected ExamDomainException 409 SessionNotOpen.');
        } catch (ExamDomainException $exception) {
            $this->assertSame(409, $exception->statusCode);
            $this->assertSame('SessionNotOpen', $exception->errorCode);
        }
    }

    public function test_rejects_start_with_422_when_access_code_is_invalid(): void
    {
        $now = Carbon::parse('2026-12-15 09:30:00');
        $student = $this->makeStudent(10);
        $session = $this->makeOpenSession(5, ['access_code' => 'HUCE2026']);

        $sessionRepo = $this->mock(ExamSessionRepositoryInterface::class);
        $resultRepo = $this->mock(ExamResultRepositoryInterface::class);
        $answerRepo = $this->mock(StudentAnswerRepositoryInterface::class);
        $submissionService = $this->mock(SubmissionService::class);

        $sessionRepo->shouldReceive('findPublicForAttemptStart')->once()->with(5)->andReturn($session);
        $resultRepo->shouldReceive('findInProgressForStudentInSession')->once()->with(5, 10)->andReturnNull();
        $resultRepo->shouldReceive('hasDisqualifiedForStudentInSession')->once()->with(5, 10)->andReturnFalse();
        $resultRepo->shouldNotReceive('countForStudentInSession');

        $service = new StudentExamService($sessionRepo, $resultRepo, $answerRepo, $submissionService);

        try {
            $service->startAttempt($student, 5, 'WRONG_CODE', null, null, $now);
            $this->fail('Expected ExamDomainException 422 InvalidAccessCode.');
        } catch (ExamDomainException $exception) {
            $this->assertSame(422, $exception->statusCode);
            $this->assertSame('InvalidAccessCode', $exception->errorCode);
        }
    }

    public function test_rejects_start_with_409_when_max_attempts_reached(): void
    {
        $now = Carbon::parse('2026-12-15 09:30:00');
        $student = $this->makeStudent(10);
        $session = $this->makeOpenSession(5, ['max_attempts' => 1]);

        $sessionRepo = $this->mock(ExamSessionRepositoryInterface::class);
        $resultRepo = $this->mock(ExamResultRepositoryInterface::class);
        $answerRepo = $this->mock(StudentAnswerRepositoryInterface::class);
        $submissionService = $this->mock(SubmissionService::class);

        $sessionRepo->shouldReceive('findPublicForAttemptStart')->once()->with(5)->andReturn($session);
        $resultRepo->shouldReceive('findInProgressForStudentInSession')->once()->with(5, 10)->andReturnNull();
        $resultRepo->shouldReceive('hasDisqualifiedForStudentInSession')->once()->with(5, 10)->andReturnFalse();
        $resultRepo->shouldReceive('countForStudentInSession')->once()->with(5, 10)->andReturn(1);
        $resultRepo->shouldNotReceive('create');

        $service = new StudentExamService($sessionRepo, $resultRepo, $answerRepo, $submissionService);

        try {
            $service->startAttempt($student, 5, null, null, null, $now);
            $this->fail('Expected ExamDomainException 409 MaxAttemptsReached.');
        } catch (ExamDomainException $exception) {
            $this->assertSame(409, $exception->statusCode);
            $this->assertSame('MaxAttemptsReached', $exception->errorCode);
        }
    }

    public function test_loads_light_attempt_when_with_questions_is_false(): void
    {
        $attempt = new ExamResult(['user_id' => 10, 'status' => 'in_progress']);
        $attempt->id = 50;

        $sessionRepo = $this->mock(ExamSessionRepositoryInterface::class);
        $resultRepo = $this->mock(ExamResultRepositoryInterface::class);
        $answerRepo = $this->mock(StudentAnswerRepositoryInterface::class);
        $submissionService = $this->mock(SubmissionService::class);

        $resultRepo->shouldReceive('findLightAttempt')->once()->with(50)->andReturn($attempt);
        $resultRepo->shouldNotReceive('findWithQuestionsAndAnswers');

        $service = new StudentExamService($sessionRepo, $resultRepo, $answerRepo, $submissionService);

        $resolved = $service->getExamSession(10, 50, false);

        $this->assertSame($attempt, $resolved);
    }

    public function test_throws_403_when_student_requests_another_students_attempt(): void
    {
        $attempt = new ExamResult(['user_id' => 99, 'status' => 'in_progress']);
        $attempt->id = 50;

        $sessionRepo = $this->mock(ExamSessionRepositoryInterface::class);
        $resultRepo = $this->mock(ExamResultRepositoryInterface::class);
        $answerRepo = $this->mock(StudentAnswerRepositoryInterface::class);
        $submissionService = $this->mock(SubmissionService::class);

        $resultRepo->shouldReceive('findWithQuestionsAndAnswers')->once()->with(50)->andReturn($attempt);

        $service = new StudentExamService($sessionRepo, $resultRepo, $answerRepo, $submissionService);

        try {
            $service->getExamSession(10, 50, true);
            $this->fail('Expected ExamDomainException 403 ForbiddenAttempt.');
        } catch (ExamDomainException $exception) {
            $this->assertSame(403, $exception->statusCode);
            $this->assertSame('ForbiddenAttempt', $exception->errorCode);
        }
    }

    public function test_throws_404_when_no_latest_in_progress_attempt_exists(): void
    {
        $sessionRepo = $this->mock(ExamSessionRepositoryInterface::class);
        $resultRepo = $this->mock(ExamResultRepositoryInterface::class);
        $answerRepo = $this->mock(StudentAnswerRepositoryInterface::class);
        $submissionService = $this->mock(SubmissionService::class);

        $resultRepo->shouldReceive('findLatestLightInProgressForStudent')->once()->with(10)->andReturnNull();

        $service = new StudentExamService($sessionRepo, $resultRepo, $answerRepo, $submissionService);

        try {
            $service->getExamSession(10, null, false);
            $this->fail('Expected ExamDomainException 404 NotFound.');
        } catch (ExamDomainException $exception) {
            $this->assertSame(404, $exception->statusCode);
            $this->assertSame('NotFound', $exception->errorCode);
        }
    }

    public function test_check_exam_status_rejects_completed_attempt_without_auto_submitting(): void
    {
        $attempt = new ExamResult([
            'status' => 'submitted',
            'score' => 9.25,
        ]);
        $attempt->id = 60;

        $sessionRepo = $this->mock(ExamSessionRepositoryInterface::class);
        $resultRepo = $this->mock(ExamResultRepositoryInterface::class);
        $answerRepo = $this->mock(StudentAnswerRepositoryInterface::class);
        $submissionService = $this->mock(SubmissionService::class);

        $submissionService->shouldNotReceive('autoSubmitAttempt');

        $service = new StudentExamService($sessionRepo, $resultRepo, $answerRepo, $submissionService);

        try {
            $service->checkExamStatus($attempt);
            $this->fail('Expected ExamDomainException 409 AttemptCompleted.');
        } catch (ExamDomainException $exception) {
            $this->assertSame(409, $exception->statusCode);
            $this->assertSame('AttemptCompleted', $exception->errorCode);
            $this->assertSame([
                'attempt_id' => 60,
                'status' => 'submitted',
                'score' => 9.25,
            ], $exception->contextData);
        }
    }

    /**
     * Provide timeout error codes used by answer-saving vs bookmarking flows.
     *
     * @return array<string, array{errorCode: string, expectedMessage: string}>
     */
    public static function timeoutCodeProvider(): array
    {
        return [
            'save answer timeout code' => [
                'errorCode' => 'Time Out',
                'expectedMessage' => 'Đã hết thời gian làm bài. Không thể chọn đáp án nữa.',
            ],
            'bookmark question timeout code' => [
                'errorCode' => 'TimeOut',
                'expectedMessage' => 'Đã hết thời gian làm bài. Không đánh dấu được.',
            ],
        ];
    }

    #[DataProvider('timeoutCodeProvider')]
    public function test_check_exam_status_auto_submits_expired_attempt_and_throws_409(
        string $errorCode,
        string $expectedMessage,
    ): void {
        $now = Carbon::parse('2026-12-15 10:00:00');
        $session = $this->makeOpenSession(5, [
            'duration' => 30,
            'end_time' => Carbon::parse('2026-12-15 12:00:00'),
        ]);

        $attempt = new ExamResult([
            'status' => 'in_progress',
            'started_at' => Carbon::parse('2026-12-15 09:00:00'),
        ]);
        $attempt->id = 61;
        $attempt->setRelation('examSession', $session);

        $graded = new ExamResult([
            'status' => 'auto_submitted',
            'score' => 6.5,
        ]);
        $graded->id = 61;

        $sessionRepo = $this->mock(ExamSessionRepositoryInterface::class);
        $resultRepo = $this->mock(ExamResultRepositoryInterface::class);
        $answerRepo = $this->mock(StudentAnswerRepositoryInterface::class);
        $submissionService = $this->mock(SubmissionService::class);

        $submissionService->shouldReceive('autoSubmitAttempt')
            ->once()
            ->with(
                $attempt,
                Mockery::on(fn (mixed $deadline): bool => $deadline instanceof Carbon && $deadline->format('Y-m-d H:i:s') === '2026-12-15 09:30:00'),
            )
            ->andReturn($graded);

        $service = new StudentExamService($sessionRepo, $resultRepo, $answerRepo, $submissionService);

        try {
            $service->checkExamStatus($attempt, $errorCode, $now);
            $this->fail('Expected ExamDomainException 409 on timeout.');
        } catch (ExamDomainException $exception) {
            $this->assertSame(409, $exception->statusCode);
            $this->assertSame($errorCode, $exception->errorCode);
            $this->assertSame($expectedMessage, $exception->getMessage());
            $this->assertSame([
                'attempt_id' => 61,
                'status' => 'auto_submitted',
                'score' => 6.5,
            ], $exception->contextData);
        }
    }

    public function test_resolves_remaining_seconds_and_clamps_expired_time_to_zero(): void
    {
        $session = $this->makeOpenSession(5, [
            'duration' => 45,
            'end_time' => Carbon::parse('2026-12-15 12:00:00'),
        ]);

        $attempt = new ExamResult([
            'status' => 'in_progress',
            'started_at' => Carbon::parse('2026-12-15 09:00:00'),
        ]);
        $attempt->setRelation('examSession', $session);

        $service = new StudentExamService(
            Mockery::mock(ExamSessionRepositoryInterface::class),
            Mockery::mock(ExamResultRepositoryInterface::class),
            Mockery::mock(StudentAnswerRepositoryInterface::class),
            Mockery::mock(SubmissionService::class),
        );

        $remainingBeforeDeadline = $service->resolveRemainingSeconds($attempt, Carbon::parse('2026-12-15 09:40:00'));
        $remainingAfterDeadline = $service->resolveRemainingSeconds($attempt, Carbon::parse('2026-12-15 09:50:00'));

        $this->assertSame(300, $remainingBeforeDeadline);
        $this->assertSame(0, $remainingAfterDeadline);
    }

    public function test_resolves_null_remaining_seconds_when_session_is_unlimited_without_end_time(): void
    {
        $session = $this->makeOpenSession(5, [
            'is_unlimited_time' => true,
            'end_time' => null,
        ]);

        $attempt = new ExamResult([
            'status' => 'in_progress',
            'started_at' => Carbon::parse('2026-12-15 09:00:00'),
        ]);
        $attempt->setRelation('examSession', $session);

        $service = new StudentExamService(
            Mockery::mock(ExamSessionRepositoryInterface::class),
            Mockery::mock(ExamResultRepositoryInterface::class),
            Mockery::mock(StudentAnswerRepositoryInterface::class),
            Mockery::mock(SubmissionService::class),
        );

        $remaining = $service->resolveRemainingSeconds($attempt, Carbon::parse('2026-12-15 10:00:00'));

        $this->assertNull($remaining);
    }

    private function makeStudent(int $id): User
    {
        $student = new User([
            'name' => 'Sinh Viên Test',
            'role' => 'student',
            'status' => 'active',
        ]);
        $student->id = $id;

        return $student;
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function makeOpenSession(int $id, array $overrides = []): ExamSession
    {
        $session = new ExamSession(array_merge([
            'title' => 'Phòng thi mẫu',
            'status' => 'active',
            'duration' => 60,
            'is_unlimited_time' => false,
            'max_attempts' => 2,
            'start_time' => Carbon::parse('2026-12-15 08:00:00'),
            'end_time' => Carbon::parse('2026-12-15 12:00:00'),
        ], $overrides));
        $session->id = $id;

        return $session;
    }
}
