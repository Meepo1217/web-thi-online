<?php

namespace App\Repositories\Eloquent;

use App\Models\StudentAnswer;
use App\Repositories\Contracts\StudentAnswerRepositoryInterface;

class StudentAnswerRepository extends BaseRepository implements StudentAnswerRepositoryInterface
{
    /**
     * Create a new student answer repository instance.
     */
    public function __construct(StudentAnswer $model)
    {
        parent::__construct($model);
    }

    /**
     * Save or update the student's chosen answer option for a question in an exam attempt.
     */
    public function upsertAnswer(int $examResultId, int $questionId, ?int $optionId): StudentAnswer
    {
        /** @var StudentAnswer $answer */
        $answer = $this->model->newQuery()->updateOrCreate(
            [
                'exam_result_id' => $examResultId,
                'question_id' => $questionId,
            ],
            [
                'answer_id' => $optionId,
            ],
        );

        return $answer;
    }

    /**
     * Count questions that currently have a non-null chosen answer option in the given attempt.
     */
    public function countAnsweredForResult(int $examResultId): int
    {
        return $this->model->newQuery()
            ->where('exam_result_id', $examResultId)
            ->whereNotNull('answer_id')
            ->count();
    }
}
