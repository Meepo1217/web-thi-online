<?php

namespace Tests\Unit\Teacher\Services;

use App\Exceptions\ExamDomainException;
use App\Models\Answer;
use App\Models\ExamResult;
use App\Models\ExamResultQuestion;
use App\Models\Question;
use App\Models\StudentAnswer;
use App\Repositories\Contracts\ExamResultRepositoryInterface;
use App\Services\SubmissionService;
use Mockery;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class SubmissionServiceTest extends TestCase
{
    /**
     * Provide weighted grading scenarios for boundary and branch coverage.
     *
     * @return array<string, array{
     *     questions: array<int, array{question_id: int, weight: float, correct_option_id: int, chosen_option_id: ?int}>,
     *     expectedScore: float,
     *     expectedCorrect: int,
     *     expectedWrong: int,
     *     expectedSkip: int
     * }>
     */
    public static function scoreCalculationProvider(): array
    {
        return [
            'all answers correct returns 10.0' => [
                'questions' => [
                    ['question_id' => 1, 'weight' => 1.0, 'correct_option_id' => 11, 'chosen_option_id' => 11],
                    ['question_id' => 2, 'weight' => 2.0, 'correct_option_id' => 21, 'chosen_option_id' => 21],
                ],
                'expectedScore' => 10.0,
                'expectedCorrect' => 2,
                'expectedWrong' => 0,
                'expectedSkip' => 0,
            ],
            'all answers wrong returns 0.0' => [
                'questions' => [
                    ['question_id' => 1, 'weight' => 1.0, 'correct_option_id' => 11, 'chosen_option_id' => 12],
                    ['question_id' => 2, 'weight' => 1.0, 'correct_option_id' => 21, 'chosen_option_id' => 22],
                ],
                'expectedScore' => 0.0,
                'expectedCorrect' => 0,
                'expectedWrong' => 2,
                'expectedSkip' => 0,
            ],
            'all questions skipped returns 0.0' => [
                'questions' => [
                    ['question_id' => 1, 'weight' => 1.0, 'correct_option_id' => 11, 'chosen_option_id' => null],
                    ['question_id' => 2, 'weight' => 2.0, 'correct_option_id' => 21, 'chosen_option_id' => null],
                ],
                'expectedScore' => 0.0,
                'expectedCorrect' => 0,
                'expectedWrong' => 0,
                'expectedSkip' => 2,
            ],
            'weighted mixed outcomes round to two decimal places' => [
                'questions' => [
                    ['question_id' => 1, 'weight' => 1.0, 'correct_option_id' => 11, 'chosen_option_id' => 11],
                    ['question_id' => 2, 'weight' => 3.0, 'correct_option_id' => 21, 'chosen_option_id' => 21],
                    ['question_id' => 3, 'weight' => 1.0, 'correct_option_id' => 31, 'chosen_option_id' => 32],
                    ['question_id' => 4, 'weight' => 1.0, 'correct_option_id' => 41, 'chosen_option_id' => null],
                ],
                'expectedScore' => 6.67,
                'expectedCorrect' => 2,
                'expectedWrong' => 1,
                'expectedSkip' => 1,
            ],
            'empty question set returns 0.0 without division by zero' => [
                'questions' => [],
                'expectedScore' => 0.0,
                'expectedCorrect' => 0,
                'expectedWrong' => 0,
                'expectedSkip' => 0,
            ],
            'negative weight is clamped to zero' => [
                'questions' => [
                    ['question_id' => 1, 'weight' => -2.0, 'correct_option_id' => 11, 'chosen_option_id' => 11],
                ],
                'expectedScore' => 0.0,
                'expectedCorrect' => 1,
                'expectedWrong' => 0,
                'expectedSkip' => 0,
            ],
        ];
    }

    /**
     * @param  array<int, array{question_id: int, weight: float, correct_option_id: int, chosen_option_id: ?int}>  $questions
     */
    #[DataProvider('scoreCalculationProvider')]
    public function test_calculates_normalized_ten_point_score_and_counts_for_grading_scenarios(
        array $questions,
        float $expectedScore,
        int $expectedCorrect,
        int $expectedWrong,
        int $expectedSkip,
    ): void {
        $repository = Mockery::mock(ExamResultRepositoryInterface::class);
        $service = new SubmissionService($repository);
        $attempt = $this->makeAttemptWithQuestions($questions);

        $outcome = $service->calculateScore($attempt);

        $this->assertSame($expectedScore, $outcome['score']);
        $this->assertSame($expectedCorrect, $outcome['correct_count']);
        $this->assertSame($expectedWrong, $outcome['wrong_count']);
        $this->assertSame($expectedSkip, $outcome['skip_count']);
        $this->assertCount(count($questions), $outcome['grades']);
    }

    public function test_throws_409_unanswered_questions_when_not_forced(): void
    {
        $repository = Mockery::mock(ExamResultRepositoryInterface::class);
        $service = new SubmissionService($repository);
        $attempt = $this->makeAttemptWithQuestions([
            ['question_id' => 1, 'weight' => 1.0, 'correct_option_id' => 11, 'chosen_option_id' => 11],
            ['question_id' => 2, 'weight' => 1.0, 'correct_option_id' => 21, 'chosen_option_id' => null],
            ['question_id' => 3, 'weight' => 1.0, 'correct_option_id' => 31, 'chosen_option_id' => null],
        ]);

        try {
            $service->checkExamStatus($attempt, false);
            $this->fail('Expected ExamDomainException to be thrown for unanswered questions.');
        } catch (ExamDomainException $exception) {
            $this->assertSame(409, $exception->statusCode);
            $this->assertSame('UnansweredQuestions', $exception->errorCode);
            $this->assertSame([
                'attempt_id' => 101,
                'total_questions' => 3,
                'answered_count' => 1,
                'unanswered_count' => 2,
            ], $exception->contextData);
        }
    }

    public function test_allows_submission_with_unanswered_questions_when_force_submit_is_true(): void
    {
        $repository = Mockery::mock(ExamResultRepositoryInterface::class);
        $service = new SubmissionService($repository);
        $attempt = $this->makeAttemptWithQuestions([
            ['question_id' => 1, 'weight' => 1.0, 'correct_option_id' => 11, 'chosen_option_id' => null],
        ]);

        $service->checkExamStatus($attempt, true);

        $this->addToAssertionCount(1);
    }

    public function test_allows_submission_when_all_assigned_questions_are_answered(): void
    {
        $repository = Mockery::mock(ExamResultRepositoryInterface::class);
        $service = new SubmissionService($repository);
        $attempt = $this->makeAttemptWithQuestions([
            ['question_id' => 1, 'weight' => 1.0, 'correct_option_id' => 11, 'chosen_option_id' => 11],
            ['question_id' => 2, 'weight' => 1.0, 'correct_option_id' => 21, 'chosen_option_id' => 22],
        ]);

        $service->checkExamStatus($attempt, false);

        $this->addToAssertionCount(1);
    }

    public function test_returns_attempt_from_repository_when_attempt_exists(): void
    {
        $expectedAttempt = new ExamResult(['user_id' => 10, 'status' => 'in_progress']);
        $expectedAttempt->id = 55;

        $repository = $this->mock(ExamResultRepositoryInterface::class);
        $repository->shouldReceive('findWithQuestionsAndAnswers')
            ->once()
            ->with(55)
            ->andReturn($expectedAttempt);

        $service = new SubmissionService($repository);

        $result = $service->getExamSessionWithAnswers(55);

        $this->assertSame($expectedAttempt, $result);
    }

    public function test_throws_404_when_attempt_does_not_exist(): void
    {
        $repository = $this->mock(ExamResultRepositoryInterface::class);
        $repository->shouldReceive('findWithQuestionsAndAnswers')
            ->once()
            ->with(999)
            ->andReturnNull();

        $service = new SubmissionService($repository);

        try {
            $service->getExamSessionWithAnswers(999);
            $this->fail('Expected ExamDomainException 404 when attempt is missing.');
        } catch (ExamDomainException $exception) {
            $this->assertSame(404, $exception->statusCode);
            $this->assertSame('NotFound', $exception->errorCode);
        }
    }

    public function test_rejects_submit_with_403_when_attempt_belongs_to_another_student(): void
    {
        $attempt = new ExamResult(['user_id' => 20, 'status' => 'in_progress']);
        $attempt->id = 77;

        $repository = $this->mock(ExamResultRepositoryInterface::class);
        $repository->shouldReceive('findWithQuestionsAndAnswers')
            ->once()
            ->with(77)
            ->andReturn($attempt);

        $service = new SubmissionService($repository);

        try {
            $service->submitExamAttempt(10, 77, true);
            $this->fail('Expected ExamDomainException 403 for foreign attempt.');
        } catch (ExamDomainException $exception) {
            $this->assertSame(403, $exception->statusCode);
            $this->assertSame('ForbiddenAttempt', $exception->errorCode);
        }
    }

    public function test_returns_completed_attempt_immediately_without_regrading(): void
    {
        $completedAttempt = new ExamResult([
            'user_id' => 10,
            'status' => 'submitted',
            'score' => 8.5,
        ]);
        $completedAttempt->id = 88;

        $repository = $this->mock(ExamResultRepositoryInterface::class);
        $repository->shouldReceive('findWithQuestionsAndAnswers')
            ->once()
            ->with(88)
            ->andReturn($completedAttempt);

        $service = new SubmissionService($repository);

        $result = $service->submitExamAttempt(10, 88, false);

        $this->assertSame($completedAttempt, $result);
        $this->assertSame('8.50', $result->score);
    }

    public function test_auto_submit_returns_existing_completed_attempt_without_rewriting(): void
    {
        $completedAttempt = new ExamResult([
            'user_id' => 10,
            'status' => 'auto_submitted',
            'score' => 7.0,
        ]);
        $completedAttempt->id = 89;

        $repository = $this->mock(ExamResultRepositoryInterface::class);
        $repository->shouldReceive('findWithQuestionsAndAnswers')
            ->once()
            ->with(89)
            ->andReturn($completedAttempt);

        $service = new SubmissionService($repository);

        $result = $service->autoSubmitAttempt($completedAttempt);

        $this->assertSame($completedAttempt, $result);
    }

    /**
     * Build an in-memory ExamResult graph with assigned questions, answer keys, and student answers.
     *
     * @param  array<int, array{question_id: int, weight: float, correct_option_id: int, chosen_option_id: ?int}>  $specs
     */
    private function makeAttemptWithQuestions(array $specs): ExamResult
    {
        $attempt = new ExamResult([
            'user_id' => 10,
            'status' => 'in_progress',
        ]);
        $attempt->id = 101;

        $resultQuestions = collect();
        $studentAnswers = collect();

        foreach ($specs as $index => $spec) {
            $correctAnswer = new Answer([
                'question_id' => $spec['question_id'],
                'content' => 'Correct option',
                'is_correct' => true,
                'order' => 1,
            ]);
            $correctAnswer->id = $spec['correct_option_id'];

            $wrongAnswer = new Answer([
                'question_id' => $spec['question_id'],
                'content' => 'Wrong option',
                'is_correct' => false,
                'order' => 2,
            ]);
            $wrongAnswer->id = $spec['correct_option_id'] + 1;

            $question = new Question(['content' => 'Question '.$spec['question_id']]);
            $question->id = $spec['question_id'];
            $question->setRelation('answers', collect([$correctAnswer, $wrongAnswer]));

            $resultQuestion = new ExamResultQuestion([
                'exam_result_id' => $attempt->id,
                'question_id' => $spec['question_id'],
                'score' => $spec['weight'],
                'order' => $index + 1,
            ]);
            $resultQuestion->setRelation('question', $question);
            $resultQuestions->push($resultQuestion);

            if ($spec['chosen_option_id'] !== null) {
                $studentAnswer = new StudentAnswer([
                    'exam_result_id' => $attempt->id,
                    'question_id' => $spec['question_id'],
                    'answer_id' => $spec['chosen_option_id'],
                ]);
                $studentAnswer->id = $index + 1;
                $studentAnswers->push($studentAnswer);
            }
        }

        $attempt->setRelation('resultQuestions', $resultQuestions);
        $attempt->setRelation('studentAnswers', $studentAnswers);

        return $attempt;
    }
}
