<?php

namespace App\Services;

use App\Enums\ExamResultStatus;
use App\Enums\LateSubmitPolicy;
use App\Enums\ViolationPenaltyMode;
use App\Models\ExamResult;
use App\Models\ExamSession;
use Illuminate\Support\Facades\DB;

class GradingService extends BaseService
{
    /**
     * Tính điểm gốc thuần trắc nghiệm 1/4 dựa trên câu trả lời của thí sinh
     * và cập nhật lại is_correct + score_earned cho từng student_answers.
     *
     * @return array{raw_score: float, correct_count: int, total_questions: int}
     */
    public function calculateRawScore(ExamResult $result): array
    {
        $result->load(['exam.examQuestions', 'resultQuestions', 'studentAnswers.answer']);

        $scoreMap = [];

        if ($result->resultQuestions->isNotEmpty()) {
            foreach ($result->resultQuestions as $rq) {
                $scoreMap[$rq->question_id] = (float) $rq->score;
            }
        } elseif ($result->exam && $result->exam->examQuestions->isNotEmpty()) {
            foreach ($result->exam->examQuestions as $eq) {
                $scoreMap[$eq->question_id] = (float) $eq->score;
            }
        }

        $totalQuestions = count($scoreMap) > 0
            ? count($scoreMap)
            : max((int) ($result->exam?->total_questions ?? 0), $result->studentAnswers->count());

        $fallbackScore = $totalQuestions > 0 ? round(10 / $totalQuestions, 4) : 1.0;

        $rawScore = 0.0;
        $correctCount = 0;

        foreach ($result->studentAnswers as $studentAnswer) {
            $answer = $studentAnswer->answer;
            $isCorrect = $answer !== null
                && (bool) $answer->is_correct
                && (int) $answer->question_id === (int) $studentAnswer->question_id;

            $questionScore = $scoreMap[$studentAnswer->question_id] ?? $fallbackScore;
            $scoreEarned = $isCorrect ? round($questionScore, 2) : 0.00;

            if ($studentAnswer->is_correct !== $isCorrect || (float) $studentAnswer->score_earned !== $scoreEarned) {
                $studentAnswer->update([
                    'is_correct' => $isCorrect,
                    'score_earned' => $scoreEarned,
                ]);
            }

            if ($isCorrect) {
                $correctCount++;
                $rawScore += $questionScore;
            }
        }

        return [
            'raw_score' => round($rawScore, 2),
            'correct_count' => $correctCount,
            'total_questions' => $totalQuestions,
        ];
    }

    /**
     * Tính phần trăm bị trừ điểm dựa trên luật chống gian lận của ca thi:
     * - none: 0%
     * - proportional: min(100, (violation_count / max_violations) * 100) — VD: 2/5 = 40%
     * - zero_on_limit: 100% nếu violation_count >= max_violations, ngược lại 0%
     * - zero_any: 100% nếu violation_count >= 1
     */
    public function calculatePenaltyPercent(?ExamSession $session, int $violationCount): float
    {
        if (! $session || $violationCount <= 0) {
            return 0.0;
        }

        $mode = (string) ($session->violation_penalty_mode ?: ViolationPenaltyMode::Proportional->value);
        $maxViolations = (int) ($session->max_violations ?? 0);

        return match ($mode) {
            ViolationPenaltyMode::None->value => 0.0,
            ViolationPenaltyMode::ZeroAny->value => 100.0,
            ViolationPenaltyMode::ZeroOnLimit->value => ($maxViolations > 0 && $violationCount >= $maxViolations) ? 100.0 : 0.0,
            ViolationPenaltyMode::Proportional->value => $maxViolations > 0
                ? round(min(100.0, ($violationCount / $maxViolations) * 100), 2)
                : 0.0,
            default => 0.0,
        };
    }

    /**
     * Chấm điểm và chốt kết quả bài thi theo đầy đủ quy chế:
     * - Trễ giờ / không bấm nộp đúng hạn (`late_submit_policy`: `auto_submit` | `zero_score`)
     * - Trừ điểm vi phạm (`violation_penalty_mode`: `none` | `proportional` | `zero_on_limit` | `zero_any`)
     * - Cờ cưỡng chế 0 điểm (`force_zero`: dùng khi giám thị đình chỉ thi cho 0 điểm luôn)
     *
     * @param  array{
     *     status?: string,
     *     is_late_auto_submit?: bool,
     *     force_zero?: bool
     * }  $options
     */
    public function gradeResult(ExamResult $result, array $options = []): ExamResult
    {
        return DB::transaction(function () use ($result, $options): ExamResult {
            $result->load(['session', 'exam']);
            $session = $result->session;

            $calc = $this->calculateRawScore($result);
            $rawScore = $calc['raw_score'];

            $forceZero = (bool) ($options['force_zero'] ?? false);
            $isLateAutoSubmit = (bool) ($options['is_late_auto_submit'] ?? false);
            $latePolicy = (string) ($session?->late_submit_policy ?: LateSubmitPolicy::AutoSubmit->value);

            if ($forceZero) {
                $penaltyPercent = 100.0;
                $finalScore = 0.0;
            } elseif ($isLateAutoSubmit && $latePolicy === LateSubmitPolicy::ZeroScore->value) {
                $penaltyPercent = 100.0;
                $finalScore = 0.0;
            } else {
                $penaltyPercent = $this->calculatePenaltyPercent($session, (int) $result->violation_count);
                $finalScore = round(max(0.0, $rawScore * (1 - ($penaltyPercent / 100))), 2);
            }

            $targetStatus = (string) ($options['status'] ?? ExamResultStatus::Submitted->value);

            $result->update([
                'raw_score' => $rawScore,
                'penalty_percent' => $penaltyPercent,
                'score' => $finalScore,
                'status' => $targetStatus,
                'submitted_at' => $result->submitted_at ?? now(),
            ]);

            return $result->fresh()->load(['user:id,name,email,student_code', 'session', 'exam', 'violations']);
        });
    }

    /**
     * Kiểm tra bài làm đang thi (`in_progress`) đã hết thời gian quy định chưa.
     */
    public function isExpired(ExamResult $result): bool
    {
        if ($result->status !== ExamResultStatus::InProgress->value) {
            return false;
        }

        $result->load(['session', 'exam']);
        $session = $result->session;

        if (! $session) {
            return false;
        }

        if ($session->end_time && now()->greaterThan($session->end_time)) {
            return true;
        }

        if (! $session->is_unlimited_time && $result->started_at) {
            $duration = (int) ($session->duration ?: ($result->exam?->duration ?? 0));
            if ($duration > 0 && now()->greaterThan($result->started_at->copy()->addMinutes($duration))) {
                return true;
            }
        }

        return false;
    }

    /**
     * Nếu bài làm đã quá hạn nộp bài -> tự động đóng bài và áp dụng `late_submit_policy`
     * (`auto_submit`: chấm câu đã làm; `zero_score`: cho 0 điểm luôn).
     */
    public function autoFinalizeIfExpired(ExamResult $result): bool
    {
        if (! $this->isExpired($result)) {
            return false;
        }

        $this->gradeResult($result, [
            'status' => ExamResultStatus::AutoSubmitted->value,
            'is_late_auto_submit' => true,
        ]);

        return true;
    }
}
