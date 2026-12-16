<?php

namespace App\Repositories\Eloquent;

use App\Models\Exam;
use App\Models\Notification;
use App\Models\Subject;
use App\Models\User;
use App\Repositories\Contracts\DashboardRepositoryInterface;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use LogicException;

class DashboardRepository implements DashboardRepositoryInterface
{
    private const CANDIDATE_ROLES = ['student', 'Thí sinh', 'Sinh viên'];

    public function __construct(
        private readonly User $users,
        private readonly Exam $exams,
        private readonly Subject $subjects,
        private readonly Notification $notifications,
    ) {}

    /**
     * @return array{
     *     students: array{total: int, active: int},
     *     exams: array{total: int, active: int, attempts: int},
     *     subjects: array{total: int},
     *     notifications: array{total: int, unread: int}
     * }
     */
    public function getKpiStats(): array
    {
        $studentStats = $this->users->newQuery()
            ->whereIn('role', self::CANDIDATE_ROLES)
            ->selectRaw('COUNT(*) AS total')
            ->selectRaw('SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) AS active', ['active'])
            ->first();

        $examStats = $this->exams->newQuery()
            ->selectRaw('COUNT(*) AS total')
            ->selectRaw('COALESCE(SUM(attempts), 0) AS attempts')
            ->selectRaw('SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) AS active', ['active'])
            ->first();

        $notificationStats = $this->notifications->newQuery()
            ->selectRaw('COUNT(*) AS total')
            ->selectRaw('SUM(CASE WHEN is_read = ? THEN 1 ELSE 0 END) AS unread', [false])
            ->first();

        return [
            'students' => [
                'total' => (int) ($studentStats?->total ?? 0),
                'active' => (int) ($studentStats?->active ?? 0),
            ],
            'exams' => [
                'total' => (int) ($examStats?->total ?? 0),
                'active' => (int) ($examStats?->active ?? 0),
                'attempts' => (int) ($examStats?->attempts ?? 0),
            ],
            'subjects' => [
                'total' => $this->subjects->newQuery()->count(),
            ],
            'notifications' => [
                'total' => (int) ($notificationStats?->total ?? 0),
                'unread' => (int) ($notificationStats?->unread ?? 0),
            ],
        ];
    }

    /**
     * @return array<int, int>
     */
    public function getMonthlyVisitCounts(int $year): array
    {
        $monthExpression = $this->getMonthExpression();
        $startOfYear = CarbonImmutable::create($year, 1, 1, 0, 0, 0);

        $rows = DB::table('system_visits')
            ->where('created_at', '>=', $startOfYear)
            ->where('created_at', '<', $startOfYear->addYear())
            ->selectRaw("{$monthExpression} AS month, COUNT(*) AS total")
            ->groupByRaw($monthExpression)
            ->orderByRaw($monthExpression)
            ->get();

        $counts = array_fill(1, 12, 0);
        foreach ($rows as $row) {
            $month = (int) $row->month;
            if ($month >= 1 && $month <= 12) {
                $counts[$month] = (int) $row->total;
            }
        }

        return $counts;
    }

    public function recordVisit(string $sessionId): void
    {
        DB::table('system_visits')->insertOrIgnore([
            'session_id' => $sessionId,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    /**
     * @return Collection<int, Exam>
     */
    public function getRecentExams(int $limit = 6): Collection
    {
        return $this->exams->newQuery()
            ->select([
                'id',
                'code',
                'name',
                'title',
                'subject_id',
                'subject_name',
                'duration_minutes',
                'question_count',
                'attempts',
                'status',
                'starts_at',
                'ends_at',
            ])
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit($limit)
            ->get();
    }

    /**
     * @return Collection<int, Exam>
     */
    public function getTopExams(int $limit = 10): Collection
    {
        return $this->exams->newQuery()
            ->select([
                'id',
                'code',
                'name',
                'title',
                'subject_id',
                'subject_name',
                'duration_minutes',
                'question_count',
                'attempts',
                'status',
                'starts_at',
                'ends_at',
            ])
            ->orderByDesc('attempts')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit($limit)
            ->get();
    }

    private function getMonthExpression(): string
    {
        return match (DB::connection()->getDriverName()) {
            'pgsql' => 'EXTRACT(MONTH FROM created_at)',
            'mysql', 'mariadb' => 'MONTH(created_at)',
            'sqlite' => "CAST(strftime('%m', created_at) AS INTEGER)",
            default => throw new LogicException('Dashboard monthly aggregation does not support this database driver.'),
        };
    }
}
