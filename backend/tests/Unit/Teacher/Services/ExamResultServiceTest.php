<?php

namespace Tests\Unit\Teacher\Services;

use App\Exceptions\ExamDomainException;
use App\Models\ExamResult;
use App\Models\User;
use App\Repositories\Contracts\ExamResultRepositoryInterface;
use App\Services\ExamResultService;
use Illuminate\Pagination\LengthAwarePaginator;
use Tests\TestCase;

class ExamResultServiceTest extends TestCase
{
    public function test_delegates_history_pagination_to_repository(): void
    {
        $student = new User(['name' => 'Sinh Viên A']);
        $student->id = 10;
        $filters = ['search' => 'CSDL', 'mode' => 'official', 'score_range' => 'gte_8', 'per_page' => 10];
        $paginator = new LengthAwarePaginator([], 0, 10);

        $repository = $this->mock(ExamResultRepositoryInterface::class);
        $repository->shouldReceive('paginateHistoryForStudent')
            ->once()
            ->with($student, $filters)
            ->andReturn($paginator);

        $service = new ExamResultService($repository);

        $result = $service->getByStudent($student, $filters);

        $this->assertSame($paginator, $result);
    }

    public function test_returns_completed_result_detail_for_owning_student(): void
    {
        $student = new User(['name' => 'Sinh Viên A']);
        $student->id = 10;

        $examResult = new ExamResult([
            'user_id' => 10,
            'status' => 'submitted',
            'score' => 8.75,
        ]);
        $examResult->id = 45;

        $repository = $this->mock(ExamResultRepositoryInterface::class);
        $repository->shouldReceive('findWithQuestionsAndAnswers')
            ->once()
            ->with(45)
            ->andReturn($examResult);

        $service = new ExamResultService($repository);

        $detail = $service->getDetail(45, $student);

        $this->assertSame($examResult, $detail);
    }

    public function test_throws_404_when_result_does_not_exist(): void
    {
        $student = new User(['name' => 'Sinh Viên A']);
        $student->id = 10;

        $repository = $this->mock(ExamResultRepositoryInterface::class);
        $repository->shouldReceive('findWithQuestionsAndAnswers')
            ->once()
            ->with(999)
            ->andReturnNull();

        $service = new ExamResultService($repository);

        try {
            $service->getDetail(999, $student);
            $this->fail('Expected ExamDomainException 404 NotFound.');
        } catch (ExamDomainException $exception) {
            $this->assertSame(404, $exception->statusCode);
            $this->assertSame('NotFound', $exception->errorCode);
        }
    }

    public function test_throws_403_when_student_requests_another_students_result(): void
    {
        $student = new User(['name' => 'Sinh Viên A']);
        $student->id = 10;

        $foreignResult = new ExamResult([
            'user_id' => 25,
            'status' => 'submitted',
        ]);
        $foreignResult->id = 46;

        $repository = $this->mock(ExamResultRepositoryInterface::class);
        $repository->shouldReceive('findWithQuestionsAndAnswers')
            ->once()
            ->with(46)
            ->andReturn($foreignResult);

        $service = new ExamResultService($repository);

        try {
            $service->getDetail(46, $student);
            $this->fail('Expected ExamDomainException 403 ForbiddenAttempt.');
        } catch (ExamDomainException $exception) {
            $this->assertSame(403, $exception->statusCode);
            $this->assertSame('ForbiddenAttempt', $exception->errorCode);
        }
    }

    public function test_throws_409_when_result_is_still_in_progress(): void
    {
        $student = new User(['name' => 'Sinh Viên A']);
        $student->id = 10;

        $inProgressResult = new ExamResult([
            'user_id' => 10,
            'status' => 'in_progress',
        ]);
        $inProgressResult->id = 47;

        $repository = $this->mock(ExamResultRepositoryInterface::class);
        $repository->shouldReceive('findWithQuestionsAndAnswers')
            ->once()
            ->with(47)
            ->andReturn($inProgressResult);

        $service = new ExamResultService($repository);

        try {
            $service->getDetail(47, $student);
            $this->fail('Expected ExamDomainException 409 ResultNotReady.');
        } catch (ExamDomainException $exception) {
            $this->assertSame(409, $exception->statusCode);
            $this->assertSame('ResultNotReady', $exception->errorCode);
        }
    }
}
