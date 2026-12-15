<?php

namespace App\Services;

use App\Models\Exam;
use App\Repositories\Contracts\DashboardRepositoryInterface;

class DashboardService
{
    public function __construct(
        private readonly DashboardRepositoryInterface $dashboardRepository,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function getDashboard(int $year): array
    {
        $monthlyCounts = $this->dashboardRepository->getMonthlyVisitCounts($year);
        $monthlyTotal = array_sum($monthlyCounts);
        $peakCount = max($monthlyCounts);
        $peakMonth = $peakCount > 0
            ? array_search($peakCount, $monthlyCounts, true)
            : null;

        $monthlyVisits = [];
        foreach ($monthlyCounts as $month => $count) {
            $monthlyVisits[] = [
                'month' => $month,
                'month_label' => 'T'.$month,
                'label' => 'Tháng '.$month,
                'count' => $count,
            ];
        }

        $formatExam = static fn (Exam $exam): array => [
            'id' => $exam->id,
            'code' => $exam->code,
            'slug' => $exam->code ?: (string) $exam->id,
            'name' => $exam->name ?: $exam->title,
            'subject_id' => $exam->subject_id,
            'subject_name' => $exam->subject_name,
            'question_count' => $exam->question_count,
            'duration_minutes' => $exam->duration_minutes,
            'attempts' => $exam->attempts,
            'status' => $exam->status,
            'starts_at' => $exam->starts_at?->toISOString(),
            'ends_at' => $exam->ends_at?->toISOString(),
        ];

        $recentExams = $this->dashboardRepository->getRecentExams()
            ->map($formatExam)
            ->all();

        $topExams = $this->dashboardRepository->getTopExams()
            ->map($formatExam)
            ->all();

        return [
            'year' => $year,
            'kpi' => $this->dashboardRepository->getKpiStats(),
            'monthly_visits' => $monthlyVisits,
            'monthly_visit_summary' => [
                'total_visits' => $monthlyTotal,
                'peak_visits' => $peakCount,
                'peak_month' => $peakMonth,
                'average_visits_per_month' => round($monthlyTotal / 12, 1),
            ],
            'recent_exams' => $recentExams,
            'top_exams' => $topExams,
        ];
    }

    public function recordVisit(string $sessionId): void
    {
        $this->dashboardRepository->recordVisit($sessionId);
    }
}
