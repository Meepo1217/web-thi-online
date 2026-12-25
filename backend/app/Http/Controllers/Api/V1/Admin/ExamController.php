<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreExamRequest;
use App\Http\Requests\UpdateExamRequest;
use App\Http\Resources\ExamResource;
use App\Services\AdminExamService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ExamController extends Controller
{
    public function __construct(
        private readonly AdminExamService $examService
    ) {}

    public function index(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'search' => ['sometimes', 'nullable', 'string', 'max:255'],
            'subject' => ['sometimes', 'nullable', 'string', 'max:255'],
            'subject_id' => ['sometimes', 'nullable', 'integer', 'exists:subjects,id'],
            'status' => ['sometimes', 'string', Rule::in(['all', 'draft', 'active', 'upcoming', 'locked'])],
            'sort' => ['sometimes', 'string', Rule::in(['latest', 'oldest', 'name-asc', 'code-asc'])],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
            'page' => ['sometimes', 'integer', 'min:1'],
        ]);
        $result = $this->examService->listExams($filters);
        $paginator = $result['paginator'];

        return response()->json([
            'status' => 'success',
            'data' => ExamResource::collection($paginator->items()),
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
            ],
            'kpi' => $result['kpi'],
        ]);
    }

    public function store(StoreExamRequest $request): JsonResponse
    {
        $exam = $this->examService->createExam($request->validated());

        return response()->json([
            'status' => 'success',
            'message' => 'Tạo đề thi thành công.',
            'data' => new ExamResource($exam),
        ], 201);
    }

    public function show(int $id): JsonResponse
    {
        $exam = $this->examService->getExamById($id);

        return response()->json([
            'status' => 'success',
            'data' => new ExamResource($exam),
        ]);
    }

    public function update(UpdateExamRequest $request, int $id): JsonResponse
    {
        $exam = $this->examService->updateExam($id, $request->validated());

        return response()->json([
            'status' => 'success',
            'message' => 'Cập nhật đề thi thành công.',
            'data' => new ExamResource($exam),
        ]);
    }

    public function updateStatus(Request $request, int $id): JsonResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'string', Rule::in(['draft', 'active', 'upcoming', 'locked'])],
        ]);
        $exam = $this->examService->updateStatus($id, $validated['status']);

        return response()->json([
            'status' => 'success',
            'message' => 'Cập nhật trạng thái đề thi thành công.',
            'data' => new ExamResource($exam),
        ]);
    }

    public function destroy(int $id): JsonResponse
    {
        $this->examService->deleteExam($id);

        return response()->json([
            'status' => 'success',
            'message' => 'Đã xóa đề thi thành công.',
        ]);
    }

    public function bulkAction(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['required', 'integer', 'distinct', 'exists:exams,id'],
            'action' => ['required', 'string', Rule::in(['delete', 'lock', 'unlock'])],
        ]);
        $affected = $this->examService->bulkAction($validated['ids'], $validated['action']);

        return response()->json([
            'status' => 'success',
            'message' => "Đã xử lý {$affected} đề thi.",
            'affected' => $affected,
        ]);
    }
}
