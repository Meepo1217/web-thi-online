<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreQuestionRequest;
use App\Http\Requests\UpdateQuestionRequest;
use App\Http\Resources\QuestionResource;
use App\Services\AdminQuestionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class QuestionController extends Controller
{
    public function __construct(
        private readonly AdminQuestionService $questionService
    ) {}

    public function index(Request $request, int $chapterId): JsonResponse
    {
        $filters = $request->validate([
            'search' => ['sometimes', 'nullable', 'string', 'max:255'],
            'format' => ['sometimes', 'nullable', 'string', Rule::in(['single-choice', 'true-false', 'short-answer', 'essay'])],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
            'page' => ['sometimes', 'integer', 'min:1'],
        ]);
        $paginator = $this->questionService->paginateForChapter(
            $chapterId,
            $filters,
            (int) ($filters['per_page'] ?? 10)
        );

        return response()->json([
            'status' => 'success',
            'data' => QuestionResource::collection($paginator->items()),
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
            ],
        ]);
    }

    public function store(StoreQuestionRequest $request, int $chapterId): JsonResponse
    {
        $question = $this->questionService->createForChapter($chapterId, $request->validated());

        return response()->json([
            'status' => 'success',
            'data' => new QuestionResource($question),
        ], 201);
    }

    public function show(int $chapterId, int $questionId): JsonResponse
    {
        return response()->json([
            'status' => 'success',
            'data' => new QuestionResource($this->questionService->findForChapter($chapterId, $questionId)),
        ]);
    }

    public function update(UpdateQuestionRequest $request, int $chapterId, int $questionId): JsonResponse
    {
        $question = $this->questionService->updateForChapter($chapterId, $questionId, $request->validated());

        return response()->json([
            'status' => 'success',
            'data' => new QuestionResource($question),
        ]);
    }

    public function destroy(int $chapterId, int $questionId): JsonResponse
    {
        $this->questionService->deleteForChapter($chapterId, $questionId);

        return response()->json([
            'status' => 'success',
            'message' => 'Đã xóa câu hỏi.',
        ]);
    }
}
