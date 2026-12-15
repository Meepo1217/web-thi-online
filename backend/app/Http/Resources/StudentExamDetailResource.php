<?php

namespace App\Http\Resources;

use App\Models\ExamResult;
use App\Models\ExamSession;
use App\Models\StudentAnswer;
use App\Services\StudentExamSessionService;
use Illuminate\Http\Request;

/**
 * @mixin ExamSession
 */
class StudentExamDetailResource extends StudentExamResource
{
    /**
     * Transform the exam session resource into an array with exam room details and latest attempt summary.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var ExamSession $session */
        $session = $this->resource;
        $exam = $session->relationLoaded('exam') ? $session->exam : null;
        $base = parent::toArray($request);
        $state = StudentExamSessionService::buildStudentSessionState($session);

        /** @var ExamResult|null $latestResult */
        $latestResult = $state['latest_attempt'];
        $totalQuestions = (int) ($base['questions_count'] ?? 0);

        return array_merge($base, [
            'description' => $exam?->description,
            'passing_score' => $exam?->pass_score !== null ? round((float) $exam->pass_score, 2) : null,
            'show_answers_after_submit' => (bool) $session->allow_review_solutions,
            'in_progress_attempt_id' => $state['in_progress_attempt_id'],
            'start_block_reason' => $state['start_block_reason'],
            'latest_attempt' => $latestResult !== null
                ? $this->formatLatestAttempt($latestResult, $totalQuestions)
                : null,
        ]);
    }

    /**
     * Format the student's latest completed exam result without leaking answer keys.
     *
     * @return array<string, mixed>
     */
    private function formatLatestAttempt(ExamResult $result, int $totalQuestions): array
    {
        $answers = $result->relationLoaded('studentAnswers')
            ? $result->studentAnswers
            : collect();

        $correctCount = $answers->where('is_correct', true)->count();
        $wrongCount = $answers->filter(function (StudentAnswer $answer): bool {
            return $answer->answer_id !== null && $answer->is_correct === false;
        })->count();
        $skipCount = max(0, $totalQuestions - ($correctCount + $wrongCount));

        return [
            'id' => $result->id,
            'attempt_number' => $result->attempt_number,
            'status' => $result->status,
            'score' => $result->score !== null ? round((float) $result->score, 2) : 0.0,
            'correct_count' => $correctCount,
            'wrong_count' => $wrongCount,
            'skip_count' => $skipCount,
            'duration_seconds' => $result->durationSeconds(),
            'started_at' => $result->started_at?->toISOString(),
            'submitted_at' => $result->submitted_at?->toISOString(),
        ];
    }
}
