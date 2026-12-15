<?php

namespace App\Http\Resources;

use App\Models\Answer;
use App\Models\ExamResult;
use App\Models\ExamResultQuestion;
use App\Models\StudentAnswer;
use App\Services\StudentExamSessionService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Collection;

/**
 * @mixin ExamResult
 */
class StudentExamAttemptResource extends JsonResource
{
    /**
     * Transform an active student exam attempt into a safe payload without answer keys or explanations.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var ExamResult $attempt */
        $attempt = $this->resource;
        $session = $attempt->relationLoaded('examSession') ? $attempt->examSession : null;
        $exam = $session !== null && $session->relationLoaded('exam') ? $session->exam : null;
        $subject = $exam !== null && $exam->relationLoaded('subject') ? $exam->subject : null;

        $now = now();
        $durationMinutes = $session !== null ? $session->effectiveDurationMinutes() : ($exam?->duration ?? 45);
        $deadline = $session !== null
            ? StudentExamSessionService::resolveAttemptDeadline($attempt, $session, $durationMinutes)
            : null;
        $remainingSeconds = $deadline !== null
            ? max(0, (int) $now->diffInSeconds($deadline, false))
            : null;

        $studentAnswersByQuestion = ($attempt->relationLoaded('studentAnswers') ? $attempt->studentAnswers : collect())
            ->keyBy(fn (StudentAnswer $sa): int => (int) $sa->question_id);

        $resultQuestions = $attempt->relationLoaded('resultQuestions') ? $attempt->resultQuestions : collect();
        $questions = [];
        $answeredCount = 0;
        $flaggedCount = 0;

        /** @var ExamResultQuestion $resultQuestion */
        foreach ($resultQuestions as $index => $resultQuestion) {
            $question = $resultQuestion->relationLoaded('question') ? $resultQuestion->question : null;
            if ($question === null) {
                continue;
            }

            /** @var StudentAnswer|null $studentAnswer */
            $studentAnswer = $studentAnswersByQuestion->get((int) $question->id);
            $selectedOptionId = $studentAnswer?->answer_id !== null ? (int) $studentAnswer->answer_id : null;
            $isFlagged = (bool) $resultQuestion->is_flagged;

            if ($selectedOptionId !== null) {
                $answeredCount++;
            }

            if ($isFlagged) {
                $flaggedCount++;
            }

            $orderedAnswers = $this->orderAnswersForSnapshot(
                $question->relationLoaded('answers') ? $question->answers : collect(),
                is_array($resultQuestion->shuffled_answer_ids) ? $resultQuestion->shuffled_answer_ids : [],
            );

            $options = [];
            foreach ($orderedAnswers->values() as $optIdx => $answer) {
                $options[] = [
                    'id' => $answer->id,
                    'key' => chr(65 + $optIdx),
                    'content' => $answer->content,
                ];
            }

            $questions[] = [
                'order' => $resultQuestion->order > 0 ? $resultQuestion->order : ($index + 1),
                'question_id' => $question->id,
                'content' => $question->content,
                'type' => $question->type,
                'image' => $question->image,
                'score' => round((float) $resultQuestion->score, 2),
                'is_flagged' => $isFlagged,
                'selected_option_id' => $selectedOptionId,
                'options' => $options,
            ];
        }

        return [
            'id' => $attempt->id,
            'attempt_id' => $attempt->id,
            'exam_session_id' => $attempt->exam_session_id,
            'exam_id' => $attempt->exam_id,
            'attempt_number' => $attempt->attempt_number,
            'status' => $attempt->status,
            'title' => $session !== null && $session->title !== '' ? $session->title : ($exam?->title ?? ''),
            'room_code' => $session?->room ?? 'ONLINE',
            'exam_code' => $exam?->code,
            'department' => $session?->department,
            'subject_name' => $subject?->name,
            'duration_minutes' => $durationMinutes,
            'is_unlimited_time' => (bool) ($session?->is_unlimited_time ?? false),
            'started_at' => $attempt->started_at?->toISOString(),
            'deadline_at' => $deadline?->toISOString(),
            'remaining_seconds' => $remainingSeconds,
            'server_now' => $now->toISOString(),
            'total_questions' => count($questions),
            'answered_count' => $answeredCount,
            'flagged_count' => $flaggedCount,
            'violation_count' => (int) ($attempt->violation_count ?? 0),
            'max_violations' => (int) ($session?->max_violations ?? 5),
            'violation_penalty_mode' => $session?->violation_penalty_mode ?: 'proportional',
            'auto_submit_on_violation' => (bool) ($session?->auto_submit_on_violation ?? true),
            'full_screen_lock' => (bool) ($session?->full_screen_lock ?? false),
            'block_tab_switch' => (bool) ($session?->block_tab_switch ?? true),
            'questions' => $questions,
        ];
    }

    /**
     * Order a question's answer options according to the saved shuffled_answer_ids snapshot.
     *
     * @param  Collection<int, Answer>  $answers
     * @param  array<int, int|string>  $shuffledIds
     * @return Collection<int, Answer>
     */
    private function orderAnswersForSnapshot(Collection $answers, array $shuffledIds): Collection
    {
        if ($shuffledIds === []) {
            return $answers->sortBy('order')->values();
        }

        $byId = $answers->keyBy(fn (Answer $answer): int => (int) $answer->id);
        $ordered = collect();

        foreach ($shuffledIds as $rawId) {
            $id = (int) $rawId;
            if ($byId->has($id)) {
                $ordered->push($byId->get($id));
                $byId->forget($id);
            }
        }

        foreach ($byId->sortBy('order') as $remaining) {
            $ordered->push($remaining);
        }

        return $ordered->values();
    }
}
