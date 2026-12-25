<?php

namespace Tests\Feature\Admin;

use App\Models\Exam;
use App\Models\Notification;
use App\Models\Subject;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_returns_real_aggregates_monthly_visits_and_six_recent_exams(): void
    {
        $owner = User::factory()->create(['role' => 'teacher', 'status' => 'active']);
        User::factory()->create(['role' => 'student', 'status' => 'active']);
        User::factory()->create(['role' => 'Thí sinh', 'status' => 'banned']);
        User::factory()->create(['role' => 'teacher', 'status' => 'active']);
        $subject = Subject::factory()->for($owner, 'createdBy')->create();

        Notification::factory()->for($owner)->create(['is_read' => false]);
        Notification::factory()->for($owner)->create(['is_read' => true]);

        $examDates = [
            ['name' => 'Đề tháng một', 'created_at' => '2026-01-05 10:00:00', 'attempts' => 1, 'status' => 'active'],
            ['name' => 'Đề tháng hai 1', 'created_at' => '2026-02-05 10:00:00', 'attempts' => 2, 'status' => 'active'],
            ['name' => 'Đề tháng hai 2', 'created_at' => '2026-02-15 10:00:00', 'attempts' => 3, 'status' => 'locked'],
            ['name' => 'Đề tháng ba 1', 'created_at' => '2026-03-05 10:00:00', 'attempts' => 4, 'status' => 'upcoming'],
            ['name' => 'Đề tháng ba 2', 'created_at' => '2026-03-15 10:00:00', 'attempts' => 5, 'status' => 'active'],
            ['name' => 'Đề tháng ba mới nhất', 'created_at' => '2026-03-25 10:00:00', 'attempts' => 6, 'status' => 'active'],
            ['name' => 'Đề năm trước', 'created_at' => '2025-12-20 10:00:00', 'attempts' => 7, 'status' => 'locked'],
        ];

        foreach ($examDates as $index => $attributes) {
            Exam::factory()
                ->for($subject)
                ->for($owner, 'createdBy')
                ->create([
                    ...$attributes,
                    'question_count' => 20 + $index,
                    'duration_minutes' => 45 + $index,
                    'starts_at' => CarbonImmutable::parse('2026-04-01 08:00:00'),
                    'ends_at' => CarbonImmutable::parse('2026-04-01 09:00:00'),
                ]);
        }

        $response = $this->getJson('/api/admin/dashboard?year=2026');

        $response
            ->assertOk()
            ->assertHeader('content-type', 'application/json')
            ->assertJsonPath('status', 'success')
            ->assertJsonPath('data.year', 2026)
            ->assertJsonPath('data.kpi.students.total', 2)
            ->assertJsonPath('data.kpi.students.active', 1)
            ->assertJsonPath('data.kpi.exams.total', 7)
            ->assertJsonPath('data.kpi.exams.active', 4)
            ->assertJsonPath('data.kpi.exams.attempts', 28)
            ->assertJsonPath('data.kpi.subjects.total', 1)
            ->assertJsonPath('data.kpi.notifications.total', 2)
            ->assertJsonPath('data.kpi.notifications.unread', 1)
            ->assertJsonCount(12, 'data.monthly_visits')
            ->assertJsonPath('data.monthly_visits.0.count', 0)
            ->assertJsonPath('data.monthly_visits.11.count', 0)
            ->assertJsonPath('data.monthly_visit_summary.total_visits', 0)
            ->assertJsonPath('data.monthly_visit_summary.peak_visits', 0)
            ->assertJsonPath('data.monthly_visit_summary.peak_month', null)
            ->assertJsonPath('data.monthly_visit_summary.average_visits_per_month', 0)
            ->assertJsonCount(6, 'data.recent_exams')
            ->assertJsonPath('data.recent_exams.0.name', 'Đề tháng ba mới nhất')
            ->assertJsonPath('data.recent_exams.0.question_count', 25)
            ->assertJsonPath('data.recent_exams.0.duration_minutes', 50)
            ->assertJsonPath('data.recent_exams.0.attempts', 6)
            ->assertJsonCount(7, 'data.top_exams')
            ->assertJsonPath('data.top_exams.0.name', 'Đề năm trước')
            ->assertJsonPath('data.top_exams.0.attempts', 7)
            ->assertJsonStructure([
                'data' => [
                    'year',
                    'kpi' => [
                        'students' => ['total', 'active'],
                        'exams' => ['total', 'active', 'attempts'],
                        'subjects' => ['total'],
                        'notifications' => ['total', 'unread'],
                    ],
                    'monthly_visits' => [
                        '*' => ['month', 'month_label', 'label', 'count'],
                    ],
                    'monthly_visit_summary' => [
                        'total_visits',
                        'peak_visits',
                        'peak_month',
                        'average_visits_per_month',
                    ],
                    'recent_exams' => [
                        '*' => ['id', 'code', 'slug', 'name', 'question_count', 'duration_minutes', 'attempts', 'status', 'starts_at', 'ends_at'],
                    ],
                    'top_exams' => [
                        '*' => ['id', 'code', 'slug', 'name', 'question_count', 'duration_minutes', 'attempts', 'status', 'starts_at', 'ends_at'],
                    ],
                ],
            ]);
    }

    public function test_dashboard_summarizes_monthly_visits_for_the_selected_year(): void
    {
        DB::table('system_visits')->insert([
            ['session_id' => '11111111-1111-4111-8111-111111111111', 'created_at' => '2026-01-05 10:00:00', 'updated_at' => '2026-01-05 10:00:00'],
            ['session_id' => '22222222-2222-4222-8222-222222222222', 'created_at' => '2026-01-15 10:00:00', 'updated_at' => '2026-01-15 10:00:00'],
            ['session_id' => '33333333-3333-4333-8333-333333333333', 'created_at' => '2026-02-05 10:00:00', 'updated_at' => '2026-02-05 10:00:00'],
            ['session_id' => '44444444-4444-4444-8444-444444444444', 'created_at' => '2026-02-10 10:00:00', 'updated_at' => '2026-02-10 10:00:00'],
            ['session_id' => '55555555-5555-4555-8555-555555555555', 'created_at' => '2026-02-15 10:00:00', 'updated_at' => '2026-02-15 10:00:00'],
            ['session_id' => '66666666-6666-4666-8666-666666666666', 'created_at' => '2025-12-20 10:00:00', 'updated_at' => '2025-12-20 10:00:00'],
        ]);

        $response = $this->getJson('/api/admin/dashboard?year=2026');

        $response
            ->assertOk()
            ->assertJsonCount(12, 'data.monthly_visits')
            ->assertJsonPath('data.monthly_visits.0.count', 2)
            ->assertJsonPath('data.monthly_visits.1.count', 3)
            ->assertJsonPath('data.monthly_visits.11.count', 0)
            ->assertJsonPath('data.monthly_visit_summary.total_visits', 5)
            ->assertJsonPath('data.monthly_visit_summary.peak_visits', 3)
            ->assertJsonPath('data.monthly_visit_summary.peak_month', 2)
            ->assertJsonPath('data.monthly_visit_summary.average_visits_per_month', 0.4);
    }

    public function test_dashboard_rejects_an_invalid_year(): void
    {
        $this->getJson('/api/admin/dashboard?year=1900')
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['year']);

        $this->getJson('/api/admin/dashboard?year=2101')
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['year']);

        $this->getJson('/api/admin/dashboard?year=not-a-number')
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['year']);
    }

    public function test_dashboard_limits_top_exams_to_ten_ordered_by_attempts(): void
    {
        $owner = User::factory()->create(['role' => 'teacher', 'status' => 'active']);
        $subject = Subject::factory()->for($owner, 'createdBy')->create();

        foreach (range(1, 12) as $attempts) {
            Exam::factory()
                ->for($subject)
                ->for($owner, 'createdBy')
                ->create([
                    'name' => "Đề thi {$attempts}",
                    'attempts' => $attempts,
                ]);
        }

        $this->getJson('/api/admin/dashboard?year=2026')
            ->assertOk()
            ->assertJsonCount(10, 'data.top_exams')
            ->assertJsonPath('data.top_exams.0.attempts', 12)
            ->assertJsonPath('data.top_exams.9.attempts', 3);
    }
}
