<?php

namespace App\Repositories\Contracts;

use App\Models\ExamResult;

interface ExamResultRepositoryInterface extends BaseRepositoryInterface
{
    /**
     * Find an in-progress attempt for the given student inside a specific exam session.
     */
    public function findInProgressForStudentInSession(int $examSessionId, int $studentId): ?ExamResult;

    /**
     * Find the latest active in-progress attempt for the given student across sessions.
     */
    public function findLatestInProgressForStudent(int $studentId): ?ExamResult;

    /**
     * Load an attempt with exam session, assigned questions, answer options, and student answers.
     */
    public function findWithQuestionsAndAnswers(int $attemptId): ?ExamResult;

    /**
     * Load only attempt metadata and session duration for lightweight answer/bookmark validation.
     */
    public function findLightAttempt(int $attemptId): ?ExamResult;

    /**
     * Load the latest active in-progress attempt metadata without heavy question/option payloads.
     */
    public function findLatestLightInProgressForStudent(int $studentId): ?ExamResult;

    /**
     * Count total attempts recorded for a student in the given exam session.
     */
    public function countForStudentInSession(int $examSessionId, int $studentId): int;

    /**
     * Retrieve the highest attempt_number recorded for a student in the given exam session.
     */
    public function maxAttemptNumberForStudent(int $examSessionId, int $studentId): int;
}
