<?php

namespace App\Http\Controllers\Api\V1\Student;

use App\Http\Controllers\Controller;
use App\Http\Requests\Student\ListStudentExamsRequest;
use App\Http\Requests\Student\StartExamAttemptRequest;
use App\Http\Requests\Student\SubmitExamAttemptRequest;
use App\Http\Resources\StudentExamAttemptResource;
use App\Http\Resources\StudentExamDetailResource;
use App\Http\Resources\StudentExamResource;
use App\Http\Resources\StudentSubmittedResultResource;
use App\Models\User;
use App\Services\StudentExamService;
use App\Services\StudentExamSessionService;
use App\Services\SubmissionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class StudentExamController extends Controller
{
    /**
     * Create a new student exam controller instance.
     */
    public function __construct(
        private readonly StudentExamSessionService $examSessionService,
        private readonly StudentExamService $examService,
        private readonly SubmissionService $submissionService,
    ) {}

    /**
     * List available exam sessions for the authenticated student with filters and pagination.
     */
    public function index(ListStudentExamsRequest $request): JsonResponse
    {
        $student = $this->currentStudent($request);
        $validated = $request->validated();

        $paginator = $this->examSessionService->listSessionsForStudent($student, [
            'search' => $validated['search'] ?? null,
            'filter' => $validated['filter'] ?? 'all',
            'availability' => $validated['availability'] ?? 'all',
            'per_page' => isset($validated['per_page']) ? (int) $validated['per_page'] : 6,
        ]);

        return response()->json([
            'status' => 'success',
            'data' => [
                'exams' => StudentExamResource::collection($paginator->getCollection()),
                'pagination' => [
                    'current_page' => $paginator->currentPage(),
                    'last_page' => $paginator->lastPage(),
                    'per_page' => $paginator->perPage(),
                    'total' => $paginator->total(),
                    'from' => $paginator->firstItem() ?? 0,
                    'to' => $paginator->lastItem() ?? 0,
                ],
            ],
        ]);
    }

    /**
     * Retrieve exam room details and the student's latest result summary.
     */
    public function show(Request $request, int $exam): JsonResponse
    {
        $student = $this->currentStudent($request);
        $session = $this->examSessionService->getSessionDetailForStudent($exam, $student);

        if ($session === null) {
            return response()->json([
                'status' => 'error',
                'message' => 'Không tìm thấy thông tin bài thi hoặc phòng thi chưa được công bố.',
            ], 404);
        }

        return response()->json([
            'status' => 'success',
            'data' => [
                'exam' => new StudentExamDetailResource($session),
            ],
        ]);
    }

    /**
     * Start a new attempt or resume an active in-progress attempt for the given exam session.
     */
    public function start(StartExamAttemptRequest $request, int $exam): JsonResponse
    {
        $student = $this->currentStudent($request);
        $validated = $request->validated();

        $started = $this->examService->startAttempt(
            $student,
            $exam,
            $validated['access_code'] ?? null,
            $request->ip(),
            $request->userAgent(),
        );

        $statusCode = $started['resumed'] ? 200 : 201;
        $message = $started['resumed']
            ? 'Đã khôi phục phiên làm bài đang diễn ra.'
            : 'Bắt đầu làm bài thi thành công.';

        return response()->json([
            'status' => 'success',
            'message' => $message,
            'data' => [
                'resumed' => $started['resumed'],
                'attempt' => new StudentExamAttemptResource($started['attempt']),
            ],
        ], $statusCode);
    }

    /**
     * Load the current state of an active exam attempt (supports browser reload during exam).
     */
    public function take(Request $request, int $attemptId): JsonResponse
    {
        $student = $this->currentStudent($request);
        $attempt = $this->examService->getAttemptDetail($student->id, $attemptId);

        return response()->json([
            'status' => 'success',
            'data' => [
                'attempt' => new StudentExamAttemptResource($attempt),
            ],
        ]);
    }

    /**
     * Submit an exam attempt and trigger automatic grading (POST /api/exam-attempts/{attemptId}/submit).
     */
    public function submit(SubmitExamAttemptRequest $request, int $attemptId): JsonResponse
    {
        $student = $this->currentStudent($request);
        $validated = $request->validated();

        $gradedResult = $this->submissionService->submitExamAttempt(
            $student->id,
            $attemptId,
            (bool) ($validated['force_submit'] ?? false),
            is_array($validated['answers'] ?? null) ? $validated['answers'] : [],
        );

        return response()->json([
            'status' => 'success',
            'message' => 'Thông báo nộp bài thi thành công',
            'data' => [
                'result' => new StudentSubmittedResultResource($gradedResult),
            ],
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
