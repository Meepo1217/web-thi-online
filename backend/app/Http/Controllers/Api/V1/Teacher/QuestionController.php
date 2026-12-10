<?php

namespace App\Http\Controllers\Api\V1\Teacher;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Teacher\BatchDeleteQuestionRequest;
use App\Http\Requests\Api\V1\Teacher\StoreQuestionRequest;
use App\Http\Requests\Api\V1\Teacher\UpdateQuestionRequest;
use App\Http\Requests\Api\V1\Teacher\UploadQuestionImageRequest;
use App\Http\Resources\Api\V1\QuestionResource;
use App\Models\Question;
use App\Services\QuestionService;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class QuestionController extends Controller
{
    use ApiResponse;

    public function __construct(
        private readonly QuestionService $questionService
    ) {}

    public function index(Request $request): JsonResponse
    {
        Gate::authorize('viewAny', Question::class);

        $questions = $this->questionService->paginate(
            $request->only(['subject_id', 'chapter_id', 'difficulty', 'status', 'search', 'per_page'])
        );

        return $this->paginatedResponse(
            QuestionResource::collection($questions),
            'Lấy danh sách câu hỏi thành công.'
        );
    }

    public function store(StoreQuestionRequest $request): JsonResponse
    {
        Gate::authorize('create', Question::class);

        $question = $this->questionService->create($request->user(), $request->validated());

        return $this->createdResponse(
            new QuestionResource($question),
            'Tạo câu hỏi thành công.'
        );
    }

    public function show(Question $question): JsonResponse
    {
        Gate::authorize('view', $question);

        $question = $this->questionService->getDetail($question);

        return $this->successResponse(
            new QuestionResource($question),
            'Lấy chi tiết câu hỏi thành công.'
        );
    }

    public function update(UpdateQuestionRequest $request, Question $question): JsonResponse
    {
        Gate::authorize('update', $question);

        $question = $this->questionService->update($question, $request->validated());

        return $this->successResponse(
            new QuestionResource($question),
            'Cập nhật câu hỏi thành công.'
        );
    }

    public function destroy(Question $question): JsonResponse
    {
        Gate::authorize('delete', $question);

        $this->questionService->delete($question);

        return $this->successResponse(null, 'Xóa câu hỏi thành công.');
    }

    public function batchDelete(BatchDeleteQuestionRequest $request): JsonResponse
    {
        Gate::authorize('viewAny', Question::class);

        $deletedCount = $this->questionService->batchDelete($request->validated('ids'));

        return $this->successResponse(
            ['deleted_count' => $deletedCount],
            "Đã xóa {$deletedCount} câu hỏi thành công."
        );
    }

    public function uploadImage(UploadQuestionImageRequest $request): JsonResponse
    {
        Gate::authorize('create', Question::class);

        $uploaded = $this->questionService->uploadImage($request->file('image'));

        return $this->createdResponse($uploaded, 'Tải ảnh câu hỏi thành công.');
    }
}
