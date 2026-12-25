<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreSubjectRequest;
use App\Http\Requests\UpdateSubjectRequest;
use App\Http\Resources\SubjectResource;
use App\Services\AdminSubjectService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class SubjectController extends Controller
{
    public function __construct(
        private readonly AdminSubjectService $subjectService
    ) {}

    /**
     * Display a paginated listing of subjects with search, sort, and KPI stats.
     */
    public function index(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'search' => ['sometimes', 'nullable', 'string', 'max:255'],
            'sort' => ['sometimes', 'string', Rule::in(['latest', 'name-asc', 'code-asc'])],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
            'page' => ['sometimes', 'integer', 'min:1'],
        ]);
        $result = $this->subjectService->listSubjects($filters);
        $paginator = $result['paginator'];

        return response()->json([
            'status' => 'success',
            'data' => SubjectResource::collection($paginator->items()),
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
            ],
            'kpi' => $result['kpi'],
        ]);
    }

    /**
     * Store a newly created subject.
     */
    public function store(StoreSubjectRequest $request): JsonResponse
    {
        $subject = $this->subjectService->createSubject($request->validated());

        return response()->json([
            'status' => 'success',
            'message' => 'Tạo môn học thành công.',
            'data' => new SubjectResource($subject),
        ], 201);
    }

    /**
     * Display the specified subject.
     */
    public function show(int $id): JsonResponse
    {
        $subject = $this->subjectService->getSubjectById($id);

        return response()->json([
            'status' => 'success',
            'data' => new SubjectResource($subject),
        ]);
    }

    /**
     * Update the specified subject.
     */
    public function update(UpdateSubjectRequest $request, int $id): JsonResponse
    {
        $subject = $this->subjectService->updateSubject($id, $request->validated());

        return response()->json([
            'status' => 'success',
            'message' => 'Cập nhật môn học thành công.',
            'data' => new SubjectResource($subject),
        ]);
    }

    /**
     * Delete the specified subject.
     */
    public function destroy(int $id): JsonResponse
    {
        $this->subjectService->deleteSubject($id);

        return response()->json([
            'status' => 'success',
            'message' => 'Đã xóa môn học thành công.',
        ]);
    }

    /**
     * Delete multiple selected subjects.
     */
    public function bulkAction(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['required', 'integer', 'distinct', 'exists:subjects,id'],
            'action' => ['required', 'string', Rule::in(['delete'])],
        ]);
        $affected = $this->subjectService->bulkDelete($validated['ids']);

        return response()->json([
            'status' => 'success',
            'message' => "Đã xóa {$affected} môn học.",
            'affected' => $affected,
        ]);
    }
}
