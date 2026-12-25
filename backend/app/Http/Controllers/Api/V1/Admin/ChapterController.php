<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreChapterRequest;
use App\Http\Requests\UpdateChapterRequest;
use App\Http\Resources\ChapterResource;
use App\Services\AdminChapterService;
use Illuminate\Http\JsonResponse;

class ChapterController extends Controller
{
    public function __construct(
        private readonly AdminChapterService $chapterService
    ) {}

    public function index(int $subjectId): JsonResponse
    {
        return response()->json([
            'status' => 'success',
            'data' => ChapterResource::collection($this->chapterService->listForSubject($subjectId)),
        ]);
    }

    public function store(StoreChapterRequest $request, int $subjectId): JsonResponse
    {
        $chapter = $this->chapterService->createForSubject($subjectId, $request->validated());

        return response()->json([
            'status' => 'success',
            'data' => new ChapterResource($chapter),
        ], 201);
    }

    public function show(int $subjectId, int $chapterId): JsonResponse
    {
        return response()->json([
            'status' => 'success',
            'data' => new ChapterResource($this->chapterService->findForSubject($subjectId, $chapterId)),
        ]);
    }

    public function update(UpdateChapterRequest $request, int $subjectId, int $chapterId): JsonResponse
    {
        $chapter = $this->chapterService->updateForSubject($subjectId, $chapterId, $request->validated());

        return response()->json([
            'status' => 'success',
            'data' => new ChapterResource($chapter),
        ]);
    }

    public function destroy(int $subjectId, int $chapterId): JsonResponse
    {
        $this->chapterService->deleteForSubject($subjectId, $chapterId);

        return response()->json([
            'status' => 'success',
            'message' => 'Đã xóa chương và các câu hỏi liên quan.',
        ]);
    }
}
