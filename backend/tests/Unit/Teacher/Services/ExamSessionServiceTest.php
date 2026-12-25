<?php

namespace Tests\Unit\Teacher\Services;

use App\Models\ExamResult;
use App\Models\ExamSession;
use App\Models\User;
use App\Repositories\Contracts\ExamSessionRepositoryInterface;
use App\Services\StudentExamSessionService;
use Carbon\Carbon;
use Illuminate\Pagination\LengthAwarePaginator;
use Mockery;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ExamSessionServiceTest extends TestCase
{
    /**
     * Provide deadline boundary combinations for resolveAttemptDeadline().
     *
     * @return array<string, array{
     *     startedAt: string,
     *     durationMinutes: int,
     *     isUnlimitedTime: bool,
     *     endTime: ?string,
     *     expectedDeadline: ?string
     * }>
     */
    public static function attemptDeadlineProvider(): array
    {
        return [
            'duration finishes before room end time' => [
                'startedAt' => '2026-12-15 09:00:00',
                'durationMinutes' => 45,
                'isUnlimitedTime' => false,
                'endTime' => '2026-12-15 11:00:00',
                'expectedDeadline' => '2026-12-15 09:45:00',
            ],
            'room end time closes before duration finishes' => [
                'startedAt' => '2026-12-15 10:30:00',
                'durationMinutes' => 60,
                'isUnlimitedTime' => false,
                'endTime' => '2026-12-15 11:00:00',
                'expectedDeadline' => '2026-12-15 11:00:00',
            ],
            'unlimited duration still enforces room end time' => [
                'startedAt' => '2026-12-15 09:00:00',
                'durationMinutes' => 45,
                'isUnlimitedTime' => true,
                'endTime' => '2026-12-15 12:00:00',
                'expectedDeadline' => '2026-12-15 12:00:00',
            ],
            'unlimited duration without end time has no deadline' => [
                'startedAt' => '2026-12-15 09:00:00',
                'durationMinutes' => 45,
                'isUnlimitedTime' => true,
                'endTime' => null,
                'expectedDeadline' => null,
            ],
            'finite duration without room end time uses started_at plus duration' => [
                'startedAt' => '2026-12-15 09:00:00',
                'durationMinutes' => 30,
                'isUnlimitedTime' => false,
                'endTime' => null,
                'expectedDeadline' => '2026-12-15 09:30:00',
            ],
        ];
    }

    #[DataProvider('attemptDeadlineProvider')]
    public function test_resolves_attempt_deadline_as_minimum_of_duration_and_session_end_time(
        string $startedAt,
        int $durationMinutes,
        bool $isUnlimitedTime,
        ?string $endTime,
        ?string $expectedDeadline,
    ): void {
        $result = new ExamResult([
            'started_at' => Carbon::parse($startedAt),
        ]);
        $session = new ExamSession([
            'is_unlimited_time' => $isUnlimitedTime,
            'end_time' => $endTime !== null ? Carbon::parse($endTime) : null,
        ]);

        $deadline = StudentExamSessionService::resolveAttemptDeadline($result, $session, $durationMinutes);

        $this->assertSame($expectedDeadline, $deadline?->format('Y-m-d H:i:s'));
    }

    public function test_builds_startable_ongoing_state_for_open_official_session_with_no_attempts(): void
    {
        $now = Carbon::parse('2026-12-15 10:00:00');
        $session = new ExamSession([
            'session_type' => 'official',
            'status' => 'active',
            'duration' => 60,
            'max_attempts' => 2,
            'start_time' => Carbon::parse('2026-12-15 09:00:00'),
            'end_time' => Carbon::parse('2026-12-15 12:00:00'),
        ]);
        $session->setRelation('results', collect());

        $state = StudentExamSessionService::buildStudentSessionState($session, $now);

        $this->assertSame('open', $state['availability_status']);
        $this->assertSame('ongoing', $state['category']);
        $this->assertSame(0, $state['attempts_used']);
        $this->assertSame(2, $state['attempts_remaining']);
        $this->assertFalse($state['has_in_progress_attempt']);
        $this->assertNull($state['in_progress_attempt_id']);
        $this->assertTrue($state['can_start']);
        $this->assertNull($state['start_block_reason']);
        $this->assertNull($state['latest_attempt']);
    }

    public function test_blocks_start_with_upcoming_reason_before_session_start_time(): void
    {
        $now = Carbon::parse('2026-12-15 08:30:00');
        $session = new ExamSession([
            'session_type' => 'official',
            'status' => 'published',
            'max_attempts' => 1,
            'start_time' => Carbon::parse('2026-12-15 09:00:00'),
            'end_time' => Carbon::parse('2026-12-15 11:00:00'),
        ]);
        $session->setRelation('results', collect());

        $state = StudentExamSessionService::buildStudentSessionState($session, $now);

        $this->assertSame('upcoming', $state['availability_status']);
        $this->assertSame('upcoming', $state['category']);
        $this->assertFalse($state['can_start']);
        $this->assertSame('Bài thi chưa đến thời gian mở phòng.', $state['start_block_reason']);
    }

    public function test_blocks_start_and_selects_latest_completed_attempt_when_max_attempts_reached(): void
    {
        $now = Carbon::parse('2026-12-15 10:00:00');
        $olderAttempt = new ExamResult([
            'status' => 'submitted',
            'score' => 6.0,
            'submitted_at' => Carbon::parse('2026-12-15 09:20:00'),
        ]);
        $olderAttempt->id = 1;

        $newerAttempt = new ExamResult([
            'status' => 'submitted',
            'score' => 9.0,
            'submitted_at' => Carbon::parse('2026-12-15 09:50:00'),
        ]);
        $newerAttempt->id = 2;

        $session = new ExamSession([
            'session_type' => 'official',
            'status' => 'active',
            'max_attempts' => 2,
            'start_time' => Carbon::parse('2026-12-15 09:00:00'),
            'end_time' => Carbon::parse('2026-12-15 12:00:00'),
        ]);
        $session->setRelation('results', collect([$olderAttempt, $newerAttempt]));

        $state = StudentExamSessionService::buildStudentSessionState($session, $now);

        $this->assertSame('completed', $state['category']);
        $this->assertSame(2, $state['attempts_used']);
        $this->assertSame(2, $state['completed_attempts_count']);
        $this->assertSame(0, $state['attempts_remaining']);
        $this->assertFalse($state['can_start']);
        $this->assertSame('Bạn đã sử dụng hết số lượt làm bài cho phép.', $state['start_block_reason']);
        $this->assertSame($newerAttempt, $state['latest_attempt']);
    }

    public function test_keeps_can_start_true_when_active_in_progress_attempt_can_be_resumed(): void
    {
        $now = Carbon::parse('2026-12-15 09:20:00');
        $inProgressAttempt = new ExamResult([
            'status' => 'in_progress',
            'started_at' => Carbon::parse('2026-12-15 09:00:00'),
        ]);
        $inProgressAttempt->id = 42;

        $session = new ExamSession([
            'session_type' => 'official',
            'status' => 'active',
            'duration' => 45,
            'max_attempts' => 1,
            'start_time' => Carbon::parse('2026-12-15 09:00:00'),
            'end_time' => Carbon::parse('2026-12-15 11:00:00'),
        ]);
        $session->setRelation('results', collect([$inProgressAttempt]));

        $state = StudentExamSessionService::buildStudentSessionState($session, $now);

        $this->assertTrue($state['has_in_progress_attempt']);
        $this->assertSame(42, $state['in_progress_attempt_id']);
        $this->assertTrue($state['can_start']);
        $this->assertNull($state['start_block_reason']);
    }

    public function test_marks_unlimited_practice_session_as_trial_with_null_attempts_remaining(): void
    {
        $now = Carbon::parse('2026-12-15 10:00:00');
        $session = new ExamSession([
            'session_type' => 'practice',
            'status' => 'active',
            'max_attempts' => 0,
            'start_time' => Carbon::parse('2026-12-15 09:00:00'),
            'end_time' => Carbon::parse('2026-12-15 12:00:00'),
        ]);
        $session->setRelation('results', collect());

        $state = StudentExamSessionService::buildStudentSessionState($session, $now);

        $this->assertSame('trial', $state['category']);
        $this->assertNull($state['attempts_remaining']);
        $this->assertTrue($state['can_start']);
    }

    public function test_delegates_session_listing_to_repository_with_current_timestamp(): void
    {
        $this->travelTo(Carbon::parse('2026-12-15 10:15:00'));

        $student = new User(['name' => 'Sinh Viên A']);
        $student->id = 5;
        $filters = ['search' => 'CSDL', 'filter' => 'ongoing', 'availability' => 'open', 'per_page' => 6];
        $paginator = new LengthAwarePaginator([], 0, 6);

        $repository = $this->mock(ExamSessionRepositoryInterface::class);
        $repository->shouldReceive('paginateVisibleForStudent')
            ->once()
            ->with(
                $student,
                $filters,
                Mockery::on(fn (mixed $time): bool => $time instanceof Carbon && $time->format('Y-m-d H:i:s') === '2026-12-15 10:15:00'),
            )
            ->andReturn($paginator);

        $service = new StudentExamSessionService($repository);

        $result = $service->listSessionsForStudent($student, $filters);

        $this->assertSame($paginator, $result);
    }

    public function test_delegates_session_detail_lookup_to_repository(): void
    {
        $this->travelTo(Carbon::parse('2026-12-15 10:15:00'));

        $student = new User(['name' => 'Sinh Viên A']);
        $student->id = 5;
        $session = new ExamSession(['title' => 'Thi giữa kỳ']);
        $session->id = 12;

        $repository = $this->mock(ExamSessionRepositoryInterface::class);
        $repository->shouldReceive('findVisibleForStudent')
            ->once()
            ->with(
                12,
                $student,
                Mockery::on(fn (mixed $time): bool => $time instanceof Carbon && $time->format('Y-m-d H:i:s') === '2026-12-15 10:15:00'),
            )
            ->andReturn($session);

        $service = new StudentExamSessionService($repository);

        $result = $service->getSessionDetailForStudent(12, $student);

        $this->assertSame($session, $result);
    }
}
