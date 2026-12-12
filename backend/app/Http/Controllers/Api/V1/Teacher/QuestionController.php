<?php

namespace App\Http\Controllers\Api\V1\Teacher;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Teacher\BatchDeleteQuestionRequest;
use App\Http\Requests\Api\V1\Teacher\ImportQuestionsExcelRequest;
use App\Http\Requests\Api\V1\Teacher\ImportQuestionsWordRequest;
use App\Http\Requests\Api\V1\Teacher\StoreQuestionRequest;
use App\Http\Requests\Api\V1\Teacher\UpdateQuestionRequest;
use App\Http\Requests\Api\V1\Teacher\UploadQuestionImageRequest;
use App\Http\Resources\Api\V1\QuestionResource;
use App\Models\Question;
use App\Services\DocumentExportService;
use App\Services\ExcelImportService;
use App\Services\QuestionService;
use App\Services\WordImportService;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class QuestionController extends Controller
{
    use ApiResponse;

    public function __construct(
        private readonly QuestionService $questionService,
        private readonly ExcelImportService $excelImportService,
        private readonly WordImportService $wordImportService,
        private readonly DocumentExportService $documentExportService
    ) {}

    public function index(Request $request): JsonResponse
    {
        Gate::authorize('viewAny', Question::class);

        $questions = $this->questionService->paginate(
            $request->user(),
            $request->only(['subject_id', 'chapter_id', 'difficulty', 'status', 'search', 'created_by', 'per_page'])
        );

        return $this->paginatedResponse(
            QuestionResource::collection($questions),
            'Lấy danh sách câu hỏi thành công.'
        );
    }

    public function store(StoreQuestionRequest $request): JsonResponse
    {
        Gate::authorize('create', Question::class);

        $question = $this->questionService->create(
            $request->user(),
            $request->validated(),
            $request->file('image_file')
        );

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

        $question = $this->questionService->update(
            $question,
            $request->validated(),
            $request->file('image_file')
        );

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

        $deletedCount = $this->questionService->batchDelete(
            $request->user(),
            $request->validated('ids')
        );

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

    public function importExcel(ImportQuestionsExcelRequest $request): JsonResponse
    {
        Gate::authorize('create', Question::class);

        $validated = $request->validated();
        $result = $this->excelImportService->importQuestions(
            $request->user(),
            $request->file('file'),
            (int) $validated['subject_id'],
            isset($validated['chapter_id']) ? (int) $validated['chapter_id'] : null,
            (string) ($validated['mode'] ?? 'append')
        );

        return $this->createdResponse(
            [
                'imported_count' => $result['imported_count'],
                'replaced_count' => $result['replaced_count'],
                'questions' => QuestionResource::collection($result['questions']),
            ],
            "Nhập thành công {$result['imported_count']} câu hỏi từ file Excel."
        );
    }

    public function importWord(ImportQuestionsWordRequest $request): JsonResponse
    {
        Gate::authorize('create', Question::class);

        $validated = $request->validated();
        $result = $this->wordImportService->importQuestions(
            $request->user(),
            $request->file('file'),
            (int) $validated['subject_id'],
            isset($validated['chapter_id']) ? (int) $validated['chapter_id'] : null,
            (string) ($validated['mode'] ?? 'append')
        );

        return $this->createdResponse(
            [
                'imported_count' => $result['imported_count'],
                'replaced_count' => $result['replaced_count'],
                'questions' => QuestionResource::collection($result['questions']),
            ],
            "Nhập thành công {$result['imported_count']} câu hỏi từ file Word."
        );
    }

    public function exportExcel(Request $request): BinaryFileResponse
    {
        Gate::authorize('viewAny', Question::class);

        $file = $this->documentExportService->exportQuestionBankExcel(
            $request->user(),
            $request->only(['subject_id', 'chapter_id', 'difficulty', 'search', 'created_by'])
        );

        return response()
            ->download($file['path'], $file['filename'], ['Content-Type' => $file['mime']])
            ->deleteFileAfterSend(true);
    }

    public function randomStats(Request $request): JsonResponse
    {
        Gate::authorize('viewAny', Question::class);

        $validated = $request->validate([
            'subject_id' => ['required', 'integer', 'exists:subjects,id'],
        ]);

        $stats = $this->questionService->getAvailabilityStats(
            $request->user(),
            (int) $validated['subject_id']
        );

        return $this->successResponse($stats, 'Lấy thống kê kho câu hỏi khả dụng thành công.');
    }

    public function random(Request $request): JsonResponse
    {
        Gate::authorize('viewAny', Question::class);

        $validated = $request->validate([
            'subject_id' => ['required', 'integer', 'exists:subjects,id'],
            'chapter_id' => ['nullable', 'integer', 'exists:chapters,id'],
            'easy' => ['nullable', 'integer', 'min:0', 'max:200'],
            'medium' => ['nullable', 'integer', 'min:0', 'max:200'],
            'hard' => ['nullable', 'integer', 'min:0', 'max:200'],
        ]);

        $questions = $this->questionService->generateRandom($request->user(), $validated);

        return $this->successResponse(
            QuestionResource::collection($questions),
            'Lấy danh sách câu hỏi ngẫu nhiên thành công.'
        );
    }
}
