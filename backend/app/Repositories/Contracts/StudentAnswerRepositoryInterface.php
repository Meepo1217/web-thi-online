<?php

namespace App\Repositories\Contracts;

use App\Models\StudentAnswer;

interface StudentAnswerRepositoryInterface extends BaseRepositoryInterface
{
    /**
     * Save or update the student's chosen answer option for a question in an exam attempt.
     */
    public function upsertAnswer(int $examResultId, int $questionId, ?int $optionId): StudentAnswer;

    /**
     * Count questions that currently have a non-null chosen answer option in the given attempt.
     */
    public function countAnsweredForResult(int $examResultId): int;
}
