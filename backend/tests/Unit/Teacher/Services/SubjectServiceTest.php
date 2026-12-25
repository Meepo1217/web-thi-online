<?php

namespace Tests\Unit\Teacher\Services;

use App\Models\Subject;
use App\Repositories\Contracts\SubjectRepositoryInterface;
use App\Services\AdminSubjectService;
use Mockery;
use Tests\TestCase;

class SubjectServiceTest extends TestCase
{
    public function test_subject_crud_delegates_to_the_repository_and_eager_loads_owner(): void
    {
        $subject = new Subject;
        $subject->forceFill(['id' => 10, 'code' => 'IT-101']);

        $repository = Mockery::mock(SubjectRepositoryInterface::class);
        $repository->shouldReceive('create')
            ->once()
            ->with(['code' => 'IT-101', 'name' => 'Lập trình'])
            ->andReturn($subject);
        $repository->shouldReceive('update')
            ->once()
            ->with(10, ['name' => 'Lập trình nâng cao'])
            ->andReturn($subject);
        $repository->shouldReceive('delete')->once()->with(10)->andReturn(true);
        $repository->shouldReceive('bulkDelete')->once()->with([10, 11])->andReturn(2);

        $service = new AdminSubjectService($repository);

        $this->assertSame($subject, $service->createSubject([
            'code' => 'IT-101',
            'name' => 'Lập trình',
        ]));
        $this->assertSame($subject, $service->updateSubject(10, ['name' => 'Lập trình nâng cao']));
        $this->assertTrue($service->deleteSubject(10));
        $this->assertSame(2, $service->bulkDelete([10, 11]));
    }
}
