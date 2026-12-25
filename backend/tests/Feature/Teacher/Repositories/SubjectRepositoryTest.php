<?php

namespace Tests\Feature\Repositories;

use App\Models\Subject;
use App\Models\User;
use App\Repositories\Eloquent\SubjectRepository;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SubjectRepositoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_kpi_counts_distinct_subject_owners(): void
    {
        $firstOwner = User::factory()->create();
        $secondOwner = User::factory()->create();

        Subject::factory()->count(2)->create(['created_by' => $firstOwner->id]);
        Subject::factory()->create(['created_by' => $secondOwner->id]);

        $stats = (new SubjectRepository(new Subject))->getKpiStats();

        $this->assertSame([
            'total' => 3,
            'owners' => 2,
        ], $stats);
    }
}
