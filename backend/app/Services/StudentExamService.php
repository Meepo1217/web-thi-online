<?php

namespace App\Services;

use App\Exceptions\ExamDomainException;
use App\Models\Exam;
use App\Models\ExamCriterion;
use App\Models\ExamResult;
use App\Models\ExamResultQuestion;
use App\Models\Question;
use App\Models\User;
use App\Repositories\Contracts\ExamResultRepositoryInterface;
use App\Repositories\Contracts\ExamSessionRepositoryInterface;
use App\Repositories\Contracts\StudentAnswerRepositoryInterface;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class StudentExamService extends BaseService
{
    /**
     * Create a new student exam service instance.
     */
    public function __construct(
        private readonly ExamSessionRepositoryInterface $examSessionRepository,
        private readonly ExamResultRepositoryInterface $examResultRepository,
        private readonly StudentAnswerRepositoryInterface $studentAnswerRepository,
        private readonly SubmissionService $submissionService,
    ) {}

    /**
     * Start a new exam attempt or resume an active in-progress attempt for the student.
     *
     * @return array{attempt: ExamResult, resumed: bool}
     */
    public function startAttempt(
        User $student,
        int $examSessionId,
        ?string $accessCode = null,
        ?string $ipAddress = null,
        ?string $userAgent = null,
        ?CarbonInterface $now = null,
    ): array {
        $referenceTime = $now ?? now();
        $session = $this->examSessionRepository->findPublicForAttemptStart($examSessionId);

        if ($session === null) {
            throw new ExamDomainException(
                'Không tìm thấy phòng thi hoặc phòng thi chưa được công bố.',
                'NotFound',
                404,
            );
        }

        $availabilityStatus = $session->resolveAvailabilityStatus($referenceTime);
        if ($availabilityStatus === 'upcoming') {
            throw new ExamDomainException(
                'Bài thi chưa đến thời gian mở phòng.',
                'SessionNotOpen',
                409,
            );
        }

        $existingInProgress = $this->examResultRepository->findInProgressForStudentInSession($session->id, $student->id);

        if ($availabilityStatus !== 'open') {
            if ($existingInProgress !== null) {
                $this->submissionService->autoSubmitAttempt($existingInProgress, $session->end_time ?? $referenceTime);
            }

            throw new ExamDomainException(
                'Phòng thi đã thu bài / đóng, không thể làm bài được nữa.',
                'SessionClosed',
                409,
            );
        }

        if ($existingInProgress !== null) {
            $deadline = StudentExamSessionService::resolveAttemptDeadline(
                $existingInProgress,
                $session,
                $session->effectiveDurationMinutes(),
            );

            if ($deadline !== null && $deadline->lte($referenceTime)) {
                $this->submissionService->autoSubmitAttempt($existingInProgress, $deadline);
            } else {
                $hydrated = $this->examResultRepository->findWithQuestionsAndAnswers($existingInProgress->id);
                if ($hydrated !== null) {
                    return [
                        'attempt' => $hydrated,
                        'resumed' => true,
                    ];
                }
            }
        }

        $hasDisqualified = ExamResult::query()
            ->where('exam_session_id', $session->id)
            ->where('user_id', $student->id)
            ->where('status', 'disqualified')
            ->exists();

        if ($hasDisqualified) {
            throw new ExamDomainException(
                'Bạn đã bị đình chỉ thi tại phòng thi này.',
                'SessionClosed',
                409,
            );
        }

        if (filled($session->access_code) && trim((string) $accessCode) !== trim((string) $session->access_code)) {
            throw new ExamDomainException(
                'Mã truy cập phòng thi không chính xác.',
                'InvalidAccessCode',
                422,
            );
        }

        $attemptsUsed = $this->examResultRepository->countForStudentInSession($session->id, $student->id);
        if ($session->max_attempts > 0 && $attemptsUsed >= $session->max_attempts) {
            throw new ExamDomainException(
                'Bạn đã sử dụng hết số lượt làm bài cho phép.',
                'MaxAttemptsReached',
                409,
            );
        }

        $exam = $session->exam;
        if ($exam === null) {
            throw new ExamDomainException(
                'Phòng thi chưa được gắn đề thi hợp lệ.',
                'InvalidExamTemplate',
                409,
            );
        }

        $questionPool = $this->buildQuestionPool($exam, (bool) $session->shuffle_questions);
        if ($questionPool->isEmpty()) {
            throw new ExamDomainException(
                'Đề thi hiện chưa có câu hỏi nào để bắt đầu làm bài.',
                'EmptyExam',
                409,
            );
        }

        $createdAttempt = DB::transaction(function () use (
            $session,
            $exam,
            $student,
            $questionPool,
            $ipAddress,
            $userAgent,
            $referenceTime,
        ): ExamResult {
            $lockedAttempts = ExamResult::query()
                ->where('exam_session_id', $session->id)
                ->where('user_id', $student->id)
                ->lockForUpdate()
                ->get(['id', 'attempt_number']);

            $lockedCount = $lockedAttempts->count();

            if ($session->max_attempts > 0 && $lockedCount >= $session->max_attempts) {
                throw new ExamDomainException(
                    'Bạn đã sử dụng hết số lượt làm bài cho phép.',
                    'MaxAttemptsReached',
                    409,
                );
            }

            $nextAttemptNumber = (int) ($lockedAttempts->max('attempt_number') ?? 0) + 1;

            /** @var ExamResult $result */
            $result = $this->examResultRepository->create([
                'exam_session_id' => $session->id,
                'exam_id' => $exam->id,
                'user_id' => $student->id,
                'attempt_number' => $nextAttemptNumber,
                'score' => null,
                'status' => 'in_progress',
                'started_at' => $referenceTime,
                'submitted_at' => null,
                'ip_address' => $ipAddress,
                'user_agent' => $userAgent,
                'violation_count' => 0,
            ]);

            $snapshotRows = [];
            $timestamp = now();

            foreach ($questionPool->values() as $index => $entry) {
                /** @var Question $question */
                $question = $entry['question'];
                $answerIds = $question->answers
                    ->sortBy('order')
                    ->pluck('id')
                    ->map(fn (mixed $id): int => (int) $id)
                    ->values();

                if ($session->shuffle_answers) {
                    $answerIds = $answerIds->shuffle()->values();
                }

                $snapshotRows[] = [
                    'exam_result_id' => $result->id,
                    'question_id' => $question->id,
                    'score' => $entry['score'],
                    'order' => $index + 1,
                    'shuffled_answer_ids' => json_encode($answerIds->all()),
                    'is_flagged' => false,
                    'created_at' => $timestamp,
                    'updated_at' => $timestamp,
                ];
            }

            if ($snapshotRows !== []) {
                ExamResultQuestion::query()->insert($snapshotRows);
            }

            return $result;
        });

        /** @var ExamResult $hydrated */
        $hydrated = $this->examResultRepository->findWithQuestionsAndAnswers($createdAttempt->id);

        return [
            'attempt' => $hydrated,
            'resumed' => false,
        ];
    }

    /**
     * Load an active exam attempt for the student (supports browser refresh during exam).
     */
    public function getAttemptDetail(int $studentId, int $attemptId, ?CarbonInterface $now = null): ExamResult
    {
        $attempt = $this->getExamSession($studentId, $attemptId);
        $this->checkExamStatus($attempt, 'Time Out', $now);

        return $attempt;
    }

    /**
     * Process and save the student's selected answer option for a question (Sequence Diagram 1).
     *
     * @return array{
     *     attempt_id: int,
     *     question_id: int,
     *     option_id: ?int,
     *     answered_count: int,
     *     remaining_seconds: ?int
     * }
     */
    public function processAnswer(
        int $studentId,
        int $questionId,
        ?int $optionId,
        ?int $attemptId = null,
        ?CarbonInterface $now = null,
    ): array {
        $referenceTime = $now ?? now();
        $attempt = $this->getExamSession($studentId, $attemptId, false);
        $this->checkExamStatus($attempt, 'Time Out', $referenceTime);

        if ($optionId !== null) {
            $isValidAssignmentAndOption = ExamResultQuestion::query()
                ->where('exam_result_questions.exam_result_id', $attempt->id)
                ->where('exam_result_questions.question_id', $questionId)
                ->join('answers', 'answers.question_id', '=', 'exam_result_questions.question_id')
                ->where('answers.id', $optionId)
                ->exists();

            if (! $isValidAssignmentAndOption) {
                $isAssignedQuestion = ExamResultQuestion::query()
                    ->where('exam_result_id', $attempt->id)
                    ->where('question_id', $questionId)
                    ->exists();

                if (! $isAssignedQuestion) {
                    throw new ExamDomainException(
                        'Câu hỏi không thuộc đề thi của phiên làm bài này.',
                        'InvalidQuestion',
                        422,
                    );
                }

                throw new ExamDomainException(
                    'Phương án trả lời không thuộc câu hỏi đã chọn.',
                    'InvalidOption',
                    422,
                );
            }
        } else {
            $isAssignedQuestion = ExamResultQuestion::query()
                ->where('exam_result_id', $attempt->id)
                ->where('question_id', $questionId)
                ->exists();

            if (! $isAssignedQuestion) {
                throw new ExamDomainException(
                    'Câu hỏi không thuộc đề thi của phiên làm bài này.',
                    'InvalidQuestion',
                    422,
                );
            }
        }

        $this->studentAnswerRepository->upsertAnswer($attempt->id, $questionId, $optionId);
        $answeredCount = $this->studentAnswerRepository->countAnsweredForResult($attempt->id);

        return [
            'attempt_id' => $attempt->id,
            'question_id' => $questionId,
            'option_id' => $optionId,
            'answered_count' => $answeredCount,
            'remaining_seconds' => $this->resolveRemainingSeconds($attempt, $referenceTime),
        ];
    }

    /**
     * Toggle or update the bookmark/flag state of a question in the student's active attempt (Sequence Diagram 2).
     *
     * @return array{
     *     attempt_id: int,
     *     question_id: int,
     *     is_flagged: bool,
     *     flagged_count: int
     * }
     */
    public function bookmarkQuestion(
        int $studentId,
        int $questionId,
        ?int $attemptId = null,
        ?bool $isFlagged = null,
        ?CarbonInterface $now = null,
    ): array {
        $referenceTime = $now ?? now();
        $attempt = $this->getExamSession($studentId, $attemptId, false);
        $this->checkExamStatus($attempt, 'TimeOut', $referenceTime);

        /** @var ExamResultQuestion|null $assignedQuestion */
        $assignedQuestion = ExamResultQuestion::query()
            ->where('exam_result_id', $attempt->id)
            ->where('question_id', $questionId)
            ->first(['id', 'is_flagged']);

        if ($assignedQuestion === null) {
            throw new ExamDomainException(
                'Câu hỏi không thuộc đề thi của phiên làm bài này.',
                'InvalidQuestion',
                422,
            );
        }

        $newFlagState = $isFlagged ?? ! (bool) $assignedQuestion->is_flagged;
        $assignedQuestion->update([
            'is_flagged' => $newFlagState,
        ]);

        $flaggedCount = ExamResultQuestion::query()
            ->where('exam_result_id', $attempt->id)
            ->where('is_flagged', true)
            ->count();

        return [
            'attempt_id' => $attempt->id,
            'question_id' => $questionId,
            'is_flagged' => $newFlagState,
            'flagged_count' => $flaggedCount,
        ];
    }

    /**
     * Resolve the student's active exam attempt by explicit attempt ID or latest in-progress session.
     */
    public function getExamSession(int $studentId, ?int $attemptId = null, bool $withQuestions = true): ExamResult
    {
        if ($attemptId !== null) {
            $attempt = $withQuestions
                ? $this->examResultRepository->findWithQuestionsAndAnswers($attemptId)
                : $this->examResultRepository->findLightAttempt($attemptId);

            if ($attempt === null) {
                throw new ExamDomainException(
                    'Không tìm thấy phiên làm bài thi.',
                    'NotFound',
                    404,
                );
            }

            if ((int) $attempt->user_id !== $studentId) {
                throw new ExamDomainException(
                    'Bạn không có quyền truy cập phiên làm bài của thí sinh khác.',
                    'ForbiddenAttempt',
                    403,
                );
            }

            return $attempt;
        }

        $attempt = $withQuestions
            ? $this->examResultRepository->findLatestInProgressForStudent($studentId)
            : $this->examResultRepository->findLatestLightInProgressForStudent($studentId);

        if ($attempt === null) {
            throw new ExamDomainException(
                'Không tìm thấy phiên làm bài thi đang diễn ra.',
                'NotFound',
                404,
            );
        }

        return $attempt;
    }

    /**
     * Verify that the exam attempt is still active and within its server-authoritative deadline.
     */
    public function checkExamStatus(
        ExamResult $attempt,
        string $timeoutErrorCode = 'Time Out',
        ?CarbonInterface $now = null,
    ): void {
        $referenceTime = $now ?? now();

        if ($attempt->isCompleted()) {
            throw new ExamDomainException(
                'Phiên làm bài thi này đã kết thúc.',
                'AttemptCompleted',
                409,
                [
                    'attempt_id' => $attempt->id,
                    'status' => $attempt->status,
                    'score' => $attempt->score !== null ? round((float) $attempt->score, 2) : 0.0,
                ],
            );
        }

        $session = $attempt->examSession;
        if ($session === null) {
            return;
        }

        if (in_array($session->status, ['closed', 'ended'], true)) {
            $graded = $this->submissionService->autoSubmitAttempt($attempt, $session->end_time ?? $referenceTime);

            throw new ExamDomainException(
                'Ca thi đã thu bài và kết thúc. Không thể tiếp tục làm bài.',
                'AttemptCompleted',
                409,
                [
                    'attempt_id' => $graded->id,
                    'status' => $graded->status,
                    'score' => $graded->score !== null ? round((float) $graded->score, 2) : 0.0,
                ],
            );
        }

        $deadline = StudentExamSessionService::resolveAttemptDeadline(
            $attempt,
            $session,
            $session->effectiveDurationMinutes(),
        );

        if ($deadline !== null && $deadline->lte($referenceTime)) {
            $graded = $this->submissionService->autoSubmitAttempt($attempt, $deadline);
            $message = $timeoutErrorCode === 'TimeOut'
                ? 'Đã hết thời gian làm bài. Không đánh dấu được.'
                : 'Đã hết thời gian làm bài. Không thể chọn đáp án nữa.';

            throw new ExamDomainException(
                $message,
                $timeoutErrorCode,
                409,
                [
                    'attempt_id' => $graded->id,
                    'status' => $graded->status,
                    'score' => $graded->score !== null ? round((float) $graded->score, 2) : 0.0,
                ],
            );
        }
    }

    /**
     * Calculate remaining seconds until the attempt's server deadline (null when unlimited without end_time).
     */
    public function resolveRemainingSeconds(ExamResult $attempt, ?CarbonInterface $now = null): ?int
    {
        $referenceTime = $now ?? now();
        $session = $attempt->examSession;
        if ($session === null) {
            return null;
        }

        $deadline = StudentExamSessionService::resolveAttemptDeadline(
            $attempt,
            $session,
            $session->effectiveDurationMinutes(),
        );

        if ($deadline === null) {
            return null;
        }

        return max(0, (int) $referenceTime->diffInSeconds($deadline, false));
    }

    /**
     * Build the question pool and per-question scores from fixed exam questions or random criteria.
     *
     * @return Collection<int, array{question: Question, score: float}>
     */
    private function buildQuestionPool(Exam $exam, bool $shuffleQuestions): Collection
    {
        $fixedQuestions = $exam->relationLoaded('questions')
            ? $exam->questions
            : $exam->questions()->where('questions.status', 'active')->with('answers')->get();

        $pool = collect();

        if ($fixedQuestions->isNotEmpty()) {
            foreach ($fixedQuestions as $question) {
                $pivotScore = isset($question->pivot->score) ? (float) $question->pivot->score : 1.0;
                $pool->push([
                    'question' => $question,
                    'score' => $pivotScore > 0 ? $pivotScore : 1.0,
                ]);
            }
        } else {
            $criteria = $exam->relationLoaded('criteria') ? $exam->criteria : $exam->criteria()->get();
            $pickedIds = [];

            /** @var ExamCriterion $criterion */
            foreach ($criteria as $criterion) {
                $query = Question::query()
                    ->where('subject_id', $exam->subject_id)
                    ->where('status', 'active')
                    ->where('difficulty', $criterion->difficulty)
                    ->with('answers:id,question_id,content,order');

                if ($criterion->chapter_id !== null) {
                    $query->where('chapter_id', $criterion->chapter_id);
                }

                if ($pickedIds !== []) {
                    $query->whereNotIn('id', $pickedIds);
                }

                $picked = $query->inRandomOrder()->limit($criterion->quantity)->get();
                $score = (float) ($criterion->score_per_question ?: 1.0);

                foreach ($picked as $question) {
                    $pickedIds[] = $question->id;
                    $pool->push([
                        'question' => $question,
                        'score' => $score > 0 ? $score : 1.0,
                    ]);
                }
            }
        }

        if ($shuffleQuestions && $pool->count() > 1) {
            return $pool->shuffle()->values();
        }

        return $pool->values();
    }
}
