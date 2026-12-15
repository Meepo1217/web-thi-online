<?php

namespace App\Services;

use App\Enums\ExamResultStatus;
use App\Enums\LateSubmitPolicy;
use App\Enums\ViolationPenaltyMode;
use App\Enums\ViolationType;
use App\Models\ExamResult;
use App\Models\ExamSession;
use App\Models\ExamViolation;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AntiCheatingService extends BaseService
{
    private const DEBOUNCE_SECONDS = 3;

    public function __construct(
        private readonly GradingService $gradingService
    ) {}

    /**
     * Ghi nhận hành vi vi phạm từ máy thí sinh, chống ghi trùng (debounce 3s),
     * tự phát hiện đổi IP, tính % phạt dự kiến và tự động thu bài nếu chạm ngưỡng.
     *
     * @return array{
     *     recorded: bool,
     *     debounced: bool,
     *     violation: ExamViolation|null,
     *     violation_count: int,
     *     max_violations: int,
     *     estimated_penalty_percent: float,
     *     violation_penalty_mode: string,
     *     force_submitted: bool,
     *     reason: string|null,
     *     result: ExamResult
     * }
     */
    public function recordViolation(
        User $student,
        ExamResult $result,
        string $type,
        ?string $detail = null,
        ?string $ipAddress = null,
        ?string $userAgent = null
    ): array {
        if ($result->user_id !== $student->id) {
            throw new AuthorizationException('Bạn không có quyền ghi nhận vi phạm cho bài làm của thí sinh khác.');
        }

        if ($type === ViolationType::TeacherWarning->value) {
            throw ValidationException::withMessages([
                'type' => ['Loại vi phạm teacher_warning chỉ dành cho giám thị phòng thi.'],
            ]);
        }

        $result->loadMissing(['session', 'exam']);
        $session = $result->session;
        $maxViolations = (int) ($session?->max_violations ?? 0);
        $penaltyMode = (string) ($session?->violation_penalty_mode ?: ViolationPenaltyMode::Proportional->value);

        if ($result->status !== ExamResultStatus::InProgress->value) {
            return [
                'recorded' => false,
                'debounced' => false,
                'violation' => null,
                'violation_count' => (int) $result->violation_count,
                'max_violations' => $maxViolations,
                'estimated_penalty_percent' => (float) ($result->penalty_percent ?? 0.0),
                'violation_penalty_mode' => $penaltyMode,
                'force_submitted' => true,
                'reason' => 'already_finished',
                'result' => $result,
            ];
        }

        // Nếu thí sinh đã quá thời gian làm bài -> áp dụng luật quá hạn (auto_submit hoặc 0 điểm)
        if ($this->gradingService->autoFinalizeIfExpired($result)) {
            $result->refresh();

            return [
                'recorded' => false,
                'debounced' => false,
                'violation' => null,
                'violation_count' => (int) $result->violation_count,
                'max_violations' => $maxViolations,
                'estimated_penalty_percent' => (float) ($result->penalty_percent ?? 0.0),
                'violation_penalty_mode' => $penaltyMode,
                'force_submitted' => true,
                'reason' => 'expired',
                'result' => $result,
            ];
        }

        return DB::transaction(function () use ($result, $session, $type, $detail, $ipAddress, $userAgent, $maxViolations, $penaltyMode): array {
            /** @var ExamResult $lockedResult */
            $lockedResult = ExamResult::query()->lockForUpdate()->findOrFail($result->id);

            if ($lockedResult->status !== ExamResultStatus::InProgress->value) {
                return [
                    'recorded' => false,
                    'debounced' => false,
                    'violation' => null,
                    'violation_count' => (int) $lockedResult->violation_count,
                    'max_violations' => $maxViolations,
                    'estimated_penalty_percent' => (float) ($lockedResult->penalty_percent ?? 0.0),
                    'violation_penalty_mode' => $penaltyMode,
                    'force_submitted' => true,
                    'reason' => 'already_finished',
                    'result' => $lockedResult,
                ];
            }

            // Chống spam log khi trình duyệt bắn đúp sự kiện liên tiếp trong vài giây
            $recentDuplicate = $lockedResult->violations()
                ->where('type', $type)
                ->where('occurred_at', '>=', now()->subSeconds(self::DEBOUNCE_SECONDS))
                ->exists();

            if ($recentDuplicate) {
                return [
                    'recorded' => false,
                    'debounced' => true,
                    'violation' => null,
                    'violation_count' => (int) $lockedResult->violation_count,
                    'max_violations' => $maxViolations,
                    'estimated_penalty_percent' => $this->gradingService->calculatePenaltyPercent($session, (int) $lockedResult->violation_count),
                    'violation_penalty_mode' => $penaltyMode,
                    'force_submitted' => false,
                    'reason' => 'debounced',
                    'result' => $lockedResult,
                ];
            }

            $violation = $lockedResult->violations()->create([
                'type' => $type,
                'detail' => $detail !== null ? trim($detail) : null,
                'ip_address' => $ipAddress,
                'user_agent' => $userAgent,
                'occurred_at' => now(),
            ]);

            $addedViolations = 1;

            // Tự động phát hiện thay đổi địa chỉ IP so với lúc bắt đầu làm bài
            if ($ipAddress !== null
                && $lockedResult->ip_address !== null
                && $lockedResult->ip_address !== $ipAddress
                && $type !== ViolationType::IpChanged->value
            ) {
                $alreadyLoggedThisIp = $lockedResult->violations()
                    ->where('type', ViolationType::IpChanged->value)
                    ->where('ip_address', $ipAddress)
                    ->exists();

                if (! $alreadyLoggedThisIp) {
                    $lockedResult->violations()->create([
                        'type' => ViolationType::IpChanged->value,
                        'detail' => "Phát hiện đổi IP từ {$lockedResult->ip_address} sang {$ipAddress}",
                        'ip_address' => $ipAddress,
                        'user_agent' => $userAgent,
                        'occurred_at' => now(),
                    ]);
                    $addedViolations++;
                }
            }

            $newCount = (int) $lockedResult->violation_count + $addedViolations;
            $estimatedPenalty = $this->gradingService->calculatePenaltyPercent($session, $newCount);

            $lockedResult->update([
                'violation_count' => $newCount,
                'penalty_percent' => $estimatedPenalty,
            ]);

            $forceSubmitted = false;
            $reason = null;

            $shouldAutoSubmit = $maxViolations > 0
                && $newCount >= $maxViolations
                && (bool) ($session?->auto_submit_on_violation ?? false);

            if ($shouldAutoSubmit) {
                $lockedResult = $this->gradingService->gradeResult($lockedResult, [
                    'status' => ExamResultStatus::AutoSubmitted->value,
                ]);
                $forceSubmitted = true;
                $reason = 'max_violations_reached';
            }

            return [
                'recorded' => true,
                'debounced' => false,
                'violation' => $violation,
                'violation_count' => $newCount,
                'max_violations' => $maxViolations,
                'estimated_penalty_percent' => $forceSubmitted ? (float) $lockedResult->penalty_percent : $estimatedPenalty,
                'violation_penalty_mode' => $penaltyMode,
                'force_submitted' => $forceSubmitted,
                'reason' => $reason,
                'result' => $lockedResult,
            ];
        });
    }

    /**
     * Ảnh chụp giám sát phòng thi trực tiếp cho Giảng viên / Admin.
     * Tự động thu bài các bài làm đã quá hạn nộp (theo late_submit_policy).
     *
     * @return array<string, mixed>
     */
    public function getSessionMonitorSnapshot(ExamSession $session): array
    {
        $session->load(['exam.subject']);

        // Tự động chốt điểm các bài làm quá hạn giờ
        $inProgressResults = $session->results()
            ->where('status', ExamResultStatus::InProgress->value)
            ->get();

        foreach ($inProgressResults as $item) {
            $this->gradingService->autoFinalizeIfExpired($item);
        }

        $results = $session->results()
            ->with([
                'user:id,name,email,student_code',
                'violations' => fn ($q) => $q->latest('occurred_at')->limit(5),
            ])
            ->withCount([
                'resultQuestions',
                'studentAnswers as answered_count' => fn ($q) => $q->whereNotNull('answer_id'),
                'violations as total_violation_logs_count',
            ])
            ->orderByDesc('violation_count')
            ->orderBy('id')
            ->get();

        $totalQuestionsFallback = (int) ($session->exam?->total_questions ?? 0);

        $students = $results->map(function (ExamResult $r) use ($session, $totalQuestionsFallback): array {
            $totalQ = (int) ($r->result_questions_count ?: $totalQuestionsFallback);
            $estimatedPenalty = $r->status === ExamResultStatus::InProgress->value
                ? $this->gradingService->calculatePenaltyPercent($session, (int) $r->violation_count)
                : (float) ($r->penalty_percent ?? 0.0);

            return [
                'result_id' => $r->id,
                'user_id' => $r->user_id,
                'student_code' => $r->user?->student_code ?? ('SV-'.$r->user_id),
                'name' => $r->user?->name ?? 'Thí sinh',
                'email' => $r->user?->email ?? '',
                'status' => $r->status,
                'answered_count' => (int) ($r->answered_count ?? 0),
                'total_questions' => $totalQ,
                'violation_count' => (int) $r->violation_count,
                'raw_score' => $r->raw_score !== null ? (float) $r->raw_score : null,
                'penalty_percent' => $estimatedPenalty,
                'score' => $r->score !== null ? (float) $r->score : null,
                'ip_address' => $r->ip_address,
                'started_at' => $r->started_at?->toISOString(),
                'submitted_at' => $r->submitted_at?->toISOString(),
                'recent_violations' => $r->violations->map(fn (ExamViolation $v) => [
                    'id' => $v->id,
                    'type' => $v->type,
                    'detail' => $v->detail,
                    'occurred_at' => $v->occurred_at?->toISOString(),
                ])->values()->all(),
            ];
        })->values()->all();

        $inProgressCount = $results->where('status', ExamResultStatus::InProgress->value)->count();
        $submittedCount = $results->whereIn('status', [
            ExamResultStatus::Submitted->value,
            ExamResultStatus::AutoSubmitted->value,
            ExamResultStatus::Graded->value,
        ])->count();
        $disqualifiedCount = $results->where('status', ExamResultStatus::Disqualified->value)->count();
        $warningStudentsCount = $results->where('violation_count', '>', 0)->count();
        $totalViolations = (int) $results->sum('violation_count');

        return [
            'session' => [
                'id' => $session->id,
                'title' => $session->title,
                'room' => $session->room,
                'access_code' => $session->access_code,
                'status' => $session->status,
                'duration' => $session->duration,
                'start_time' => $session->start_time?->toISOString(),
                'end_time' => $session->end_time?->toISOString(),
                'exam_title' => $session->exam?->title,
                'subject_name' => $session->exam?->subject?->name,
                'anti_cheating' => [
                    'full_screen_lock' => (bool) $session->full_screen_lock,
                    'block_tab_switch' => (bool) $session->block_tab_switch,
                    'max_violations' => (int) ($session->max_violations ?? 0),
                    'auto_submit_on_violation' => (bool) $session->auto_submit_on_violation,
                    'late_submit_policy' => (string) ($session->late_submit_policy ?: LateSubmitPolicy::AutoSubmit->value),
                    'violation_penalty_mode' => (string) ($session->violation_penalty_mode ?: ViolationPenaltyMode::Proportional->value),
                ],
            ],
            'stats' => [
                'total_students' => $results->count(),
                'in_progress_count' => $inProgressCount,
                'submitted_count' => $submittedCount,
                'disqualified_count' => $disqualifiedCount,
                'warning_students_count' => $warningStudentsCount,
                'total_violations' => $totalViolations,
            ],
            'students' => $students,
        ];
    }

    /**
     * Lấy toàn bộ nhật ký vi phạm của 1 bài làm.
     *
     * @return Collection<int, ExamViolation>
     */
    public function getResultViolations(ExamResult $result): Collection
    {
        return $result->violations()->orderByDesc('occurred_at')->get();
    }

    /**
     * Giám thị gửi cảnh báo nhắc nhở thí sinh (ghi log teacher_warning, KHÔNG cộng vào số lần vi phạm trừ điểm).
     */
    public function warnStudent(User $actor, ExamResult $result, string $message): ExamViolation
    {
        return DB::transaction(function () use ($actor, $result, $message): ExamViolation {
            return $result->violations()->create([
                'type' => ViolationType::TeacherWarning->value,
                'detail' => "[Cảnh báo từ {$actor->name}] ".trim($message),
                'occurred_at' => now(),
            ]);
        });
    }

    /**
     * Giám thị đình chỉ thi & chốt điểm ngay:
     * - zeroScore = true: cho 0.00 điểm luôn (penalty_percent = 100%)
     * - zeroScore = false: chấm điểm theo tỷ lệ vi phạm hiện tại của ca thi
     */
    public function disqualifyStudent(
        User $actor,
        ExamResult $result,
        string $reason,
        bool $zeroScore = true
    ): ExamResult {
        return DB::transaction(function () use ($actor, $result, $reason, $zeroScore): ExamResult {
            $modeNote = $zeroScore ? 'Hủy kết quả (0 điểm)' : 'Thu bài và áp dụng trừ % theo mức vi phạm';

            $result->violations()->create([
                'type' => ViolationType::TeacherWarning->value,
                'detail' => "[ĐÌNH CHỈ THI - {$actor->name}] ".trim($reason)." ({$modeNote})",
                'occurred_at' => now(),
            ]);

            return $this->gradingService->gradeResult($result, [
                'status' => ExamResultStatus::Disqualified->value,
                'force_zero' => $zeroScore,
            ]);
        });
    }

    /**
     * Giám thị thu bài trực tiếp một thí sinh đang làm dở và chấm điểm ngay.
     */
    public function collectAttempt(User $actor, ExamResult $result): ExamResult
    {
        return DB::transaction(function () use ($actor, $result): ExamResult {
            $lockedResult = ExamResult::query()->lockForUpdate()->findOrFail($result->id);

            if ($lockedResult->status !== ExamResultStatus::InProgress->value) {
                return $lockedResult->fresh()->load(['user:id,name,email,student_code', 'session', 'exam', 'violations']);
            }

            $lockedResult->violations()->create([
                'type' => ViolationType::TeacherWarning->value,
                'detail' => "[THU BÀI TRỰC TIẾP - {$actor->name}] Giám thị thu bài làm ngay.",
                'occurred_at' => now(),
            ]);

            return $this->gradingService->gradeResult($lockedResult, [
                'status' => ExamResultStatus::AutoSubmitted->value,
                'is_late_auto_submit' => false,
            ]);
        });
    }
}
