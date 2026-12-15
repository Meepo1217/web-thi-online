<?php

namespace App\Services;

use App\Exceptions\ExamDomainException;
use App\Models\Answer;
use App\Models\ExamResult;
use App\Models\ExamResultQuestion;
use App\Models\StudentAnswer;
use App\Repositories\Contracts\ExamResultRepositoryInterface;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

class SubmissionService extends BaseService
{
    /**
     * Create a new submission service instance.
     */
    public function __construct(
        private readonly ExamResultRepositoryInterface $examResultRepository,
        private readonly ?GradingService $gradingService = null,
    ) {}

    /**
     * Submit an exam attempt for the authenticated student, merge any pending answers, and calculate final score.
     *
     * @param  array<int, array{question_id: int|string, option_id?: int|string|null}>  $pendingAnswers
     */
    public function submitExamAttempt(
        int $studentId,
        int $attemptId,
        bool $forceSubmit = false,
        array $pendingAnswers = [],
        ?CarbonInterface $now = null,
    ): ExamResult {
        $referenceTime = $now ?? now();
        $attempt = $this->getExamSessionWithAnswers($attemptId);

        if ((int) $attempt->user_id !== $studentId) {
            throw new ExamDomainException(
                'Bạn không có quyền nộp bài làm của thí sinh khác.',
                'ForbiddenAttempt',
                403,
            );
        }

        if ($attempt->isCompleted()) {
            return $attempt;
        }

        $pendingChanges = $this->mergePendingAnswersInMemory($attempt, $pendingAnswers);

        $deadline = $this->resolveDeadline($attempt);
        $isExpired = $deadline !== null && $deadline->lte($referenceTime);

        $this->checkExamStatus($attempt, $forceSubmit || $isExpired);

        $finalStatus = $isExpired ? 'auto_submitted' : 'submitted';
        $submittedAt = $isExpired && $deadline !== null ? $deadline : $referenceTime;

        return $this->gradeAndFinalizeAttempt($attempt, $finalStatus, $submittedAt, $pendingChanges);
    }

    /**
     * Automatically grade and finalize an expired attempt when timeout is detected.
     */
    public function autoSubmitAttempt(ExamResult $attempt, ?CarbonInterface $submittedAt = null): ExamResult
    {
        $hydrated = $this->getExamSessionWithAnswers($attempt->id);
        if ($hydrated->isCompleted()) {
            return $hydrated;
        }

        $effectiveSubmittedAt = $submittedAt ?? $this->resolveDeadline($hydrated) ?? now();

        return $this->gradeAndFinalizeAttempt($hydrated, 'auto_submitted', $effectiveSubmittedAt, [
            'insert_question_ids' => [],
            'updated_answer_map' => [],
        ]);
    }

    /**
     * Retrieve an exam attempt along with its exam session, assigned questions, answer keys, and student answers.
     */
    public function getExamSessionWithAnswers(int $attemptId): ExamResult
    {
        $attempt = $this->examResultRepository->findWithQuestionsAndAnswers($attemptId);

        if ($attempt === null) {
            throw new ExamDomainException(
                'Không tìm thấy phiên làm bài thi.',
                'NotFound',
                404,
            );
        }

        return $attempt;
    }

    /**
     * Validate attempt status and check whether unanswered questions require student confirmation before submitting.
     */
    public function checkExamStatus(ExamResult $attempt, bool $forceSubmit = false): void
    {
        $totalQuestions = $attempt->resultQuestions->count();
        $assignedIds = $attempt->resultQuestions
            ->pluck('question_id')
            ->map(fn (mixed $id): int => (int) $id)
            ->all();

        $answeredCount = $attempt->studentAnswers
            ->filter(fn (StudentAnswer $sa): bool => $sa->answer_id !== null && in_array((int) $sa->question_id, $assignedIds, true))
            ->unique('question_id')
            ->count();

        $unansweredCount = max(0, $totalQuestions - $answeredCount);

        if ($unansweredCount > 0 && ! $forceSubmit) {
            throw new ExamDomainException(
                'Thông báo: còn câu hỏi chưa làm, bạn có muốn nộp bài không ?',
                'UnansweredQuestions',
                409,
                [
                    'attempt_id' => $attempt->id,
                    'total_questions' => $totalQuestions,
                    'answered_count' => $answeredCount,
                    'unanswered_count' => $unansweredCount,
                ],
            );
        }
    }

    /**
     * Calculate the 10-point normalized score and per-question grading outcomes for an attempt.
     *
     * @return array{
     *     score: float,
     *     correct_count: int,
     *     wrong_count: int,
     *     skip_count: int,
     *     grades: array<int, array{answer_id: ?int, is_correct: bool, score_earned: float}>
     * }
     */
    public function calculateScore(ExamResult $attempt): array
    {
        $maxWeight = 0.0;
        $earnedWeight = 0.0;
        $correctCount = 0;
        $wrongCount = 0;
        $skipCount = 0;
        $grades = [];

        $answersByQuestionId = $attempt->studentAnswers->keyBy(fn (StudentAnswer $sa): int => (int) $sa->question_id);

        /** @var ExamResultQuestion $resultQuestion */
        foreach ($attempt->resultQuestions as $resultQuestion) {
            $questionId = (int) $resultQuestion->question_id;
            $weight = max(0.0, (float) $resultQuestion->score);
            $maxWeight += $weight;

            /** @var Answer|null $correctOption */
            $correctOption = $resultQuestion->question?->answers->firstWhere('is_correct', true);
            /** @var StudentAnswer|null $studentAnswer */
            $studentAnswer = $answersByQuestionId->get($questionId);
            $chosenOptionId = $studentAnswer?->answer_id !== null ? (int) $studentAnswer->answer_id : null;

            if ($chosenOptionId === null) {
                $skipCount++;
                $grades[$questionId] = [
                    'answer_id' => null,
                    'is_correct' => false,
                    'score_earned' => 0.0,
                ];

                continue;
            }

            $isCorrect = $correctOption !== null && $chosenOptionId === (int) $correctOption->id;
            if ($isCorrect) {
                $correctCount++;
                $earnedWeight += $weight;
            } else {
                $wrongCount++;
            }

            $grades[$questionId] = [
                'answer_id' => $chosenOptionId,
                'is_correct' => $isCorrect,
                'score_earned' => $isCorrect ? round($weight, 2) : 0.0,
            ];
        }

        $normalizedScore = $maxWeight > 0 ? round(($earnedWeight / $maxWeight) * 10, 2) : 0.0;

        return [
            'score' => $normalizedScore,
            'correct_count' => $correctCount,
            'wrong_count' => $wrongCount,
            'skip_count' => $skipCount,
            'grades' => $grades,
        ];
    }

    /**
     * Merge validated client-buffered answers into the attempt's in-memory studentAnswers relation.
     *
     * @param  array<int, array{question_id: int|string, option_id?: int|string|null}>  $pendingAnswers
     * @return array{insert_question_ids: array<int, int>, updated_answer_map: array<int, ?int>}
     */
    private function mergePendingAnswersInMemory(ExamResult $attempt, array $pendingAnswers): array
    {
        if ($pendingAnswers === []) {
            return ['insert_question_ids' => [], 'updated_answer_map' => []];
        }

        $resultQuestionsByQId = $attempt->resultQuestions->keyBy(fn (ExamResultQuestion $rq): int => (int) $rq->question_id);
        $existingByQId = $attempt->studentAnswers->keyBy(fn (StudentAnswer $sa): int => (int) $sa->question_id);

        $insertQuestionIds = [];
        $updatedAnswerMap = [];

        foreach ($pendingAnswers as $entry) {
            $questionId = (int) ($entry['question_id'] ?? 0);
            $optionId = isset($entry['option_id']) && $entry['option_id'] !== null ? (int) $entry['option_id'] : null;

            /** @var ExamResultQuestion|null $assignedQuestion */
            $assignedQuestion = $resultQuestionsByQId->get($questionId);
            if ($assignedQuestion === null) {
                continue;
            }

            if ($optionId !== null && $assignedQuestion->question?->answers->firstWhere('id', $optionId) === null) {
                continue;
            }

            /** @var StudentAnswer|null $existing */
            $existing = $existingByQId->get($questionId);
            if ($existing !== null) {
                if ((int) ($existing->answer_id ?? 0) !== (int) ($optionId ?? 0)) {
                    $existing->answer_id = $optionId;
                    $updatedAnswerMap[(int) $existing->id] = $optionId;
                }
            } else {
                $newModel = new StudentAnswer([
                    'exam_result_id' => $attempt->id,
                    'question_id' => $questionId,
                    'answer_id' => $optionId,
                ]);
                $attempt->studentAnswers->push($newModel);
                $existingByQId->put($questionId, $newModel);
                $insertQuestionIds[] = $questionId;
            }
        }

        return [
            'insert_question_ids' => array_values(array_unique($insertQuestionIds)),
            'updated_answer_map' => $updatedAnswerMap,
        ];
    }

    /**
     * Persist calculated per-question grades and finalize the attempt atomically inside a database transaction.
     *
     * @param  array{insert_question_ids: array<int, int>, updated_answer_map: array<int, ?int>}  $pendingChanges
     */
    private function gradeAndFinalizeAttempt(
        ExamResult $attempt,
        string $finalStatus,
        CarbonInterface $submittedAt,
        array $pendingChanges,
    ): ExamResult {
        $wasFinalized = false;

        DB::transaction(function () use ($attempt, $finalStatus, $submittedAt, $pendingChanges, &$wasFinalized): void {
            $calculation = $this->calculateScore($attempt);
            $rawScore = $calculation['score'];
            $grading = $this->gradingService ?? app(GradingService::class);
            $penaltyPercent = $grading->calculatePenaltyPercent($attempt->examSession, (int) $attempt->violation_count);
            $finalScore = round(max(0.0, $rawScore * (1 - ($penaltyPercent / 100))), 2);
            $nowTimestamp = now();

            $affected = ExamResult::query()
                ->whereKey($attempt->id)
                ->where('status', 'in_progress')
                ->update([
                    'raw_score' => $rawScore,
                    'penalty_percent' => $penaltyPercent,
                    'score' => $finalScore,
                    'status' => $finalStatus,
                    'submitted_at' => $submittedAt,
                    'updated_at' => $nowTimestamp,
                ]);

            if ($affected === 0) {
                return;
            }

            $rowsToInsert = [];
            $groupedUpdates = [];
            $insertQuestionSet = array_flip($pendingChanges['insert_question_ids'] ?? []);
            $updatedAnswerMap = $pendingChanges['updated_answer_map'] ?? [];

            foreach ($attempt->studentAnswers as $studentAnswer) {
                $questionId = (int) $studentAnswer->question_id;
                if (! isset($calculation['grades'][$questionId])) {
                    continue;
                }

                $grade = $calculation['grades'][$questionId];
                $isCorrectVal = $grade['answer_id'] !== null ? $grade['is_correct'] : null;
                $scoreEarned = $grade['score_earned'];

                $studentAnswer->is_correct = $isCorrectVal;
                $studentAnswer->score_earned = $scoreEarned;

                if ($studentAnswer->id === null && isset($insertQuestionSet[$questionId])) {
                    $rowsToInsert[] = [
                        'exam_result_id' => $attempt->id,
                        'question_id' => $questionId,
                        'answer_id' => $grade['answer_id'],
                        'is_correct' => $isCorrectVal,
                        'score_earned' => $scoreEarned,
                        'created_at' => $nowTimestamp,
                        'updated_at' => $nowTimestamp,
                    ];

                    continue;
                }

                if ($studentAnswer->id !== null && array_key_exists((int) $studentAnswer->id, $updatedAnswerMap)) {
                    StudentAnswer::query()
                        ->whereKey($studentAnswer->id)
                        ->update([
                            'answer_id' => $updatedAnswerMap[(int) $studentAnswer->id],
                            'is_correct' => $isCorrectVal,
                            'score_earned' => $scoreEarned,
                            'updated_at' => $nowTimestamp,
                        ]);

                    continue;
                }

                if ($studentAnswer->id !== null) {
                    $groupKey = ($isCorrectVal === null ? 'null' : ($isCorrectVal ? '1' : '0'))
                        .':'.number_format($scoreEarned, 2, '.', '');

                    $groupedUpdates[$groupKey] ??= [
                        'ids' => [],
                        'is_correct' => $isCorrectVal,
                        'score_earned' => $scoreEarned,
                    ];
                    $groupedUpdates[$groupKey]['ids'][] = $studentAnswer->id;
                }
            }

            if ($rowsToInsert !== []) {
                StudentAnswer::query()->insert($rowsToInsert);
            }

            foreach ($groupedUpdates as $group) {
                StudentAnswer::query()
                    ->whereIn('id', $group['ids'])
                    ->update([
                        'is_correct' => $group['is_correct'],
                        'score_earned' => $group['score_earned'],
                        'updated_at' => $nowTimestamp,
                    ]);
            }

            $attempt->raw_score = $rawScore;
            $attempt->penalty_percent = $penaltyPercent;
            $attempt->score = $finalScore;
            $attempt->status = $finalStatus;
            $attempt->submitted_at = $submittedAt;
            $wasFinalized = true;
        });

        return $wasFinalized ? $attempt : $this->getExamSessionWithAnswers($attempt->id);
    }

    /**
     * Compute the server-authoritative deadline for the given attempt.
     */
    private function resolveDeadline(ExamResult $attempt): ?CarbonInterface
    {
        $session = $attempt->examSession;
        if ($session === null) {
            return null;
        }

        return StudentExamSessionService::resolveAttemptDeadline(
            $attempt,
            $session,
            $session->effectiveDurationMinutes(),
        );
    }
}
