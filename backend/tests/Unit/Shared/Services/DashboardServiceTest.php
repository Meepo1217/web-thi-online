<?php

namespace Tests\Unit\Shared\Services;

use App\Models\Exam;
use App\Repositories\Contracts\DashboardRepositoryInterface;
use App\Services\DashboardService;
use Illuminate\Database\Eloquent\Collection;
use Mockery;
use Tests\TestCase;

class DashboardServiceTest extends TestCase
{
    public function test_monthly_summary_uses_first_month_for_a_tied_peak(): void
    {
        $monthlyCounts = array_fill(1, 12, 0);
        $monthlyCounts[1] = 3;
        $monthlyCounts[2] = 3;

        $repository = Mockery::mock(DashboardRepositoryInterface::class);
        $repository->shouldReceive('getMonthlyVisitCounts')
            ->once()
            ->with(2026)
            ->andReturn($monthlyCounts);
        $repository->shouldReceive('getRecentExams')
            ->once()
            ->withNoArgs()
            ->andReturn(new Collection);
        $repository->shouldReceive('getTopExams')
            ->once()
            ->withNoArgs()
            ->andReturn(new Collection);
        $repository->shouldReceive('getKpiStats')
            ->once()
            ->andReturn([]);

        $dashboard = (new DashboardService($repository))->getDashboard(2026);

        $this->assertSame(12, count($dashboard['monthly_visits']));
        $this->assertSame('T1', $dashboard['monthly_visits'][0]['month_label']);
        $this->assertSame(6, $dashboard['monthly_visit_summary']['total_visits']);
        $this->assertSame(3, $dashboard['monthly_visit_summary']['peak_visits']);
        $this->assertSame(1, $dashboard['monthly_visit_summary']['peak_month']);
        $this->assertSame(0.5, $dashboard['monthly_visit_summary']['average_visits_per_month']);
    }

    public function test_dashboard_formats_recent_and_top_exams_with_known_values(): void
    {
        $exam = new Exam;
        $exam->forceFill([
            'id' => 7,
            'code' => 'EXAM-007',
            'name' => 'Đề kiểm tra',
            'title' => null,
            'subject_id' => 4,
            'subject_name' => 'Lập trình',
            'question_count' => 20,
            'duration_minutes' => 60,
            'attempts' => 12,
            'status' => 'active',
        ]);

        $repository = Mockery::mock(DashboardRepositoryInterface::class);
        $repository->shouldReceive('getMonthlyVisitCounts')->once()->with(2026)->andReturn(array_fill(1, 12, 0));
        $repository->shouldReceive('getRecentExams')->once()->andReturn(new Collection([$exam]));
        $repository->shouldReceive('getTopExams')->once()->andReturn(new Collection([$exam]));
        $repository->shouldReceive('getKpiStats')->once()->andReturn([]);

        $dashboard = (new DashboardService($repository))->getDashboard(2026);

        $this->assertSame('EXAM-007', $dashboard['recent_exams'][0]['slug']);
        $this->assertSame('Đề kiểm tra', $dashboard['top_exams'][0]['name']);
        $this->assertSame(12, $dashboard['top_exams'][0]['attempts']);
    }

    public function test_record_visit_delegates_the_session_identifier(): void
    {
        $repository = Mockery::mock(DashboardRepositoryInterface::class);
        $repository->shouldReceive('recordVisit')
            ->once()
            ->with('session-123');

        (new DashboardService($repository))->recordVisit('session-123');

        $this->addToAssertionCount(1);
    }
}
