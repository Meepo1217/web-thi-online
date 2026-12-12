<?php

namespace App\Http\Controllers\Api\V1\Teacher;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Teacher\StoreChapterRequest;
use App\Http\Requests\Api\V1\Teacher\UpdateChapterRequest;
use App\Http\Resources\Api\V1\ChapterResource;
use App\Models\Chapter;
use App\Models\Subject;
use App\Services\ChapterService;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class ChapterController extends Controller
{
    use ApiResponse;

    public function __construct(
        private readonly ChapterService $chapterService
    ) {}

    public function index(Request $request, Subject $subject): JsonResponse
    {
        Gate::authorize('viewAny', Chapter::class);
        $chapters = $this->chapterService->listBySubject($request->user(), $subject);

        return $this->successResponse(
            ChapterResource::collection($chapters),
            'Lấy danh sách chương thành công.'
        );
    }

    public function store(StoreChapterRequest $request, Subject $subject): JsonResponse
    {
        Gate::authorize('create', Chapter::class);
        $chapter = $this->chapterService->create($subject, $request->validated());

        return $this->createdResponse(
            new ChapterResource($chapter),
            'Tạo chương thành công.'
        );
    }

    public function show(Request $request, Chapter $chapter): JsonResponse
    {
        Gate::authorize('view', $chapter);
        $chapter = $this->chapterService->getDetail($request->user(), $chapter);

        return $this->successResponse(
            new ChapterResource($chapter),
            'Lấy chi tiết chương thành công.'
        );
    }

    public function update(UpdateChapterRequest $request, Chapter $chapter): JsonResponse
    {
        Gate::authorize('update', $chapter);
        $chapter = $this->chapterService->update($chapter, $request->validated());

        return $this->successResponse(
            new ChapterResource($chapter),
            'Cập nhật chương thành công.'
        );
    }

    public function destroy(Chapter $chapter): JsonResponse
    {
        Gate::authorize('delete', $chapter);
        $this->chapterService->delete($chapter);

        return $this->successResponse(null, 'Xóa chương thành công.');
    }
}
