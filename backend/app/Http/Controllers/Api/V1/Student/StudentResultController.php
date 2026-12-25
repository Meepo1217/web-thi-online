<?php

namespace App\Http\Controllers\Api\V1\Student;

use App\Http\Controllers\Controller;
use App\Http\Requests\Student\ListStudentResultsRequest;
use App\Http\Resources\StudentExamHistoryResource;
use App\Http\Resources\StudentSubmittedResultResource;
use App\Models\User;
use App\Services\ExamResultService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class StudentResultController extends Controller
{
    /**
     * Create a new student result controller instance.
     */
    public function __construct(
        private readonly ExamResultService $examResultService,
    ) {}

    /**
     * List completed exam results for the authenticated student with filters and pagination.
     */
    public function index(ListStudentResultsRequest $request): JsonResponse
    {
        $student = $this->currentStudent($request);
        $validated = $request->validated();

        $paginator = $this->examResultService->getByStudent($student, [
            'search' => $validated['search'] ?? null,
            'mode' => $validated['mode'] ?? 'all',
            'score_range' => $validated['score_range'] ?? 'all',
            'from_date' => $validated['from_date'] ?? null,
            'per_page' => isset($validated['per_page']) ? (int) $validated['per_page'] : 10,
        ]);

        return response()->json([
            'status' => 'success',
            'data' => [
                'results' => StudentExamHistoryResource::collection($paginator->getCollection()),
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
     * Retrieve detailed grading summary and question review for a completed exam attempt.
     */
    public function show(Request $request, int $result): JsonResponse
    {
        $student = $this->currentStudent($request);
        $examResult = $this->examResultService->getDetail($result, $student);

        return response()->json([
            'status' => 'success',
            'data' => [
                'result' => new StudentSubmittedResultResource($examResult),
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
