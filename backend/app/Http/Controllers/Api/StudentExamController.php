<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Student\ListStudentExamsRequest;
use App\Http\Resources\StudentExamDetailResource;
use App\Http\Resources\StudentExamResource;
use App\Models\User;
use App\Services\ExamSessionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class StudentExamController extends Controller
{
    /**
     * Create a new student exam controller instance.
     */
    public function __construct(
        private readonly ExamSessionService $examSessionService,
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
     * Resolve the authenticated student guaranteed by the "student" middleware.
     */
    private function currentStudent(Request $request): User
    {
        /** @var User $user */
        $user = $request->user();

        return $user;
    }
}
