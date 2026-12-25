<?php

namespace App\Http\Controllers\Api\V1\Student;

use App\Http\Controllers\Controller;
use App\Http\Requests\Student\BookmarkQuestionRequest;
use App\Http\Requests\Student\SaveAnswerRequest;
use App\Models\User;
use App\Services\StudentExamService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class StudentQuestionController extends Controller
{
    /**
     * Create a new student question controller instance.
     */
    public function __construct(
        private readonly StudentExamService $examService,
    ) {}

    /**
     * Save or update the student's selected answer for a question (POST /api/answers).
     */
    public function saveAnswer(SaveAnswerRequest $request): JsonResponse
    {
        $student = $this->currentStudent($request);
        $validated = $request->validated();

        $saved = $this->examService->processAnswer(
            $student->id,
            (int) $validated['question_id'],
            isset($validated['option_id']) ? (int) $validated['option_id'] : null,
            isset($validated['attempt_id']) ? (int) $validated['attempt_id'] : null,
        );

        return response()->json([
            'status' => 'success',
            'message' => 'Đã lưu câu trả lời.',
            'data' => $saved,
        ]);
    }

    /**
     * Bookmark or unbookmark a question in the student's active exam attempt (POST /api/questions/bookmark).
     */
    public function bookmark(BookmarkQuestionRequest $request): JsonResponse
    {
        $student = $this->currentStudent($request);
        $validated = $request->validated();

        $bookmarked = $this->examService->bookmarkQuestion(
            $student->id,
            (int) $validated['question_id'],
            isset($validated['attempt_id']) ? (int) $validated['attempt_id'] : null,
            array_key_exists('is_flagged', $validated) && $validated['is_flagged'] !== null
                ? (bool) $validated['is_flagged']
                : null,
        );

        return response()->json([
            'status' => 'success',
            'message' => $bookmarked['is_flagged']
                ? 'Đã đánh dấu câu hỏi.'
                : 'Đã bỏ đánh dấu câu hỏi.',
            'data' => $bookmarked,
        ]);
    }

    /**
     * Resolve the authenticated student guaranteed by the "student" middleware.
     */
    private function currentStudent(Request $request): User
    {
        /** @var User $user */
        $user = $request->user();

        return $user;
    }
}
