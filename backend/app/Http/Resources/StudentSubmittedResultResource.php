<?php

namespace App\Http\Resources;

use App\Models\Answer;
use App\Models\ExamResult;
use App\Models\ExamResultQuestion;
use App\Models\StudentAnswer;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Collection;

/**
 * @mixin ExamResult
 */
class StudentSubmittedResultResource extends JsonResource
{
    /**
     * Transform a completed exam attempt into a graded summary and optional per-question review payload.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var ExamResult $attempt */
        $attempt = $this->resource;
        $session = $attempt->relationLoaded('examSession') ? $attempt->examSession : null;
        $exam = $session !== null && $session->relationLoaded('exam') ? $session->exam : null;
        $student = $attempt->relationLoaded('user') ? $attempt->user : $request->user();

        $allowReviewQuestions = (bool) ($session?->allow_review_questions ?? true);
        $allowReviewSolutions = (bool) ($session?->allow_review_solutions ?? true);

        $studentAnswersByQuestion = ($attempt->relationLoaded('studentAnswers') ? $attempt->studentAnswers : collect())
            ->keyBy(fn (StudentAnswer $sa): int => (int) $sa->question_id);

        $resultQuestions = $attempt->relationLoaded('resultQuestions') ? $attempt->resultQuestions : collect();
        $totalQuestions = $resultQuestions->count();
        $correctCount = 0;
        $wrongCount = 0;
        $skipCount = 0;
        $reviewQuestions = [];

        /** @var ExamResultQuestion $resultQuestion */
        foreach ($resultQuestions as $index => $resultQuestion) {
            $question = $resultQuestion->relationLoaded('question') ? $resultQuestion->question : null;
            if ($question === null) {
                continue;
            }

            /** @var Collection<int, Answer> $rawAnswers */
            $rawAnswers = $question->relationLoaded('answers') ? $question->answers : collect();
            /** @var Answer|null $correctAnswer */
            $correctAnswer = $rawAnswers->firstWhere('is_correct', true);
            /** @var StudentAnswer|null $studentAnswer */
            $studentAnswer = $studentAnswersByQuestion->get((int) $question->id);
            $selectedOptionId = $studentAnswer?->answer_id !== null ? (int) $studentAnswer->answer_id : null;

            if ($selectedOptionId === null) {
                $questionStatus = 'skip';
                $skipCount++;
            } elseif ($correctAnswer !== null && $selectedOptionId === (int) $correctAnswer->id) {
                $questionStatus = 'correct';
                $correctCount++;
            } else {
                $questionStatus = 'wrong';
                $wrongCount++;
            }

            if (! $allowReviewQuestions) {
                continue;
            }

            $orderedAnswers = $this->orderAnswersForSnapshot(
                $rawAnswers,
                is_array($resultQuestion->shuffled_answer_ids) ? $resultQuestion->shuffled_answer_ids : [],
            );

            $options = [];
            foreach ($orderedAnswers->values() as $optIdx => $answer) {
                $optionPayload = [
                    'id' => $answer->id,
                    'key' => chr(65 + $optIdx),
                    'content' => $answer->content,
                    'is_chosen' => $selectedOptionId === (int) $answer->id,
                ];

                if ($allowReviewSolutions) {
                    $optionPayload['is_correct'] = (bool) $answer->is_correct;
                }

                $options[] = $optionPayload;
            }

            $reviewItem = [
                'order' => $resultQuestion->order > 0 ? $resultQuestion->order : ($index + 1),
                'question_id' => $question->id,
                'content' => $question->content,
                'image' => $question->image,
                'status' => $questionStatus,
                'score' => round((float) $resultQuestion->score, 2),
                'score_earned' => round((float) ($studentAnswer?->score_earned ?? 0.0), 2),
                'selected_option_id' => $selectedOptionId,
                'options' => $options,
            ];

            if ($allowReviewSolutions) {
                $reviewItem['correct_option_id'] = $correctAnswer?->id;
                $reviewItem['explanation'] = $question->explanation;
            }

            $reviewQuestions[] = $reviewItem;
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
            'duration_minutes' => $session !== null ? $session->effectiveDurationMinutes() : ($exam?->duration ?? 45),
            'candidate_name' => $student?->name,
            'candidate_code' => $student?->student_code,
            'raw_score' => $attempt->raw_score !== null ? round((float) $attempt->raw_score, 2) : null,
            'penalty_percent' => $attempt->penalty_percent !== null ? round((float) $attempt->penalty_percent, 2) : 0.0,
            'violation_count' => (int) ($attempt->violation_count ?? 0),
            'score' => $attempt->score !== null ? round((float) $attempt->score, 2) : 0.0,
            'max_score' => 10.0,
            'passing_score' => $exam?->pass_score !== null ? round((float) $exam->pass_score, 2) : null,
            'total_questions' => $totalQuestions,
            'correct_count' => $correctCount,
            'wrong_count' => $wrongCount,
            'skip_count' => $skipCount,
            'duration_seconds' => $attempt->durationSeconds(),
            'started_at' => $attempt->started_at?->toISOString(),
            'submitted_at' => $attempt->submitted_at?->toISOString(),
            'allow_review_questions' => $allowReviewQuestions,
            'allow_review_solutions' => $allowReviewSolutions,
            'questions' => $reviewQuestions,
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
