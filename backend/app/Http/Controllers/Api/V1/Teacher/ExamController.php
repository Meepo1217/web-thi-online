<?php

namespace App\Http\Controllers\Api\V1\Teacher;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Teacher\AutoGenerateExamRequest;
use App\Http\Requests\Api\V1\Teacher\ImportExamExcelRequest;
use App\Http\Requests\Api\V1\Teacher\ImportExamWordRequest;
use App\Http\Requests\Api\V1\Teacher\StoreExamRequest;
use App\Http\Requests\Api\V1\Teacher\SyncExamCriteriaRequest;
use App\Http\Requests\Api\V1\Teacher\SyncExamQuestionsRequest;
use App\Http\Requests\Api\V1\Teacher\UpdateExamRequest;
use App\Http\Requests\Api\V1\Teacher\UpdateExamStatusRequest;
use App\Http\Resources\Api\V1\ExamResource;
use App\Models\Exam;
use App\Services\DocumentExportService;
use App\Services\ExamService;
use App\Services\ExcelImportService;
use App\Services\WordImportService;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ExamController extends Controller
{
    use ApiResponse;

    public function __construct(
        private readonly ExamService $examService,
        private readonly ExcelImportService $excelImportService,
        private readonly WordImportService $wordImportService,
        private readonly DocumentExportService $documentExportService
    ) {}

    public function index(Request $request): JsonResponse
    {
        Gate::authorize('viewAny', Exam::class);

        $exams = $this->examService->paginate(
            $request->user(),
            $request->only(['subject_id', 'chapter_id', 'status', 'search', 'created_by', 'per_page'])
        );

        return $this->paginatedResponse(
            ExamResource::collection($exams),
            'Lấy danh sách đề thi thành công.'
        );
    }

    public function store(StoreExamRequest $request): JsonResponse
    {
        Gate::authorize('create', Exam::class);

        $exam = $this->examService->create($request->user(), $request->validated());

        return $this->createdResponse(
            new ExamResource($exam),
            'Tạo đề thi thành công.'
        );
    }

    public function show(Exam $exam): JsonResponse
    {
        Gate::authorize('view', $exam);

        $exam = $this->examService->getDetail($exam);

        return $this->successResponse(
            new ExamResource($exam),
            'Lấy chi tiết đề thi thành công.'
        );
    }

    public function update(UpdateExamRequest $request, Exam $exam): JsonResponse
    {
        Gate::authorize('update', $exam);

        $exam = $this->examService->update($exam, $request->validated());

        return $this->successResponse(
            new ExamResource($exam),
            'Cập nhật đề thi thành công.'
        );
    }

    public function updateStatus(UpdateExamStatusRequest $request, Exam $exam): JsonResponse
    {
        Gate::authorize('update', $exam);

        $exam = $this->examService->updateStatus($exam, $request->validated('status'));

        return $this->successResponse(
            new ExamResource($exam),
            'Cập nhật trạng thái đề thi thành công.'
        );
    }

    public function destroy(Exam $exam): JsonResponse
    {
        Gate::authorize('delete', $exam);

        $this->examService->delete($exam);

        return $this->successResponse(null, 'Xóa đề thi thành công.');
    }

    public function syncQuestions(SyncExamQuestionsRequest $request, Exam $exam): JsonResponse
    {
        Gate::authorize('update', $exam);

        $exam = $this->examService->syncQuestions(
            $request->user(),
            $exam,
            $request->validated('questions')
        );

        return $this->successResponse(
            new ExamResource($exam),
            'Cập nhật danh sách câu hỏi cho đề thi thành công.'
        );
    }

    public function syncCriteria(SyncExamCriteriaRequest $request, Exam $exam): JsonResponse
    {
        Gate::authorize('update', $exam);

        $exam = $this->examService->syncCriteria(
            $request->user(),
            $exam,
            $request->validated('criteria')
        );

        return $this->successResponse(
            new ExamResource($exam),
            'Cập nhật ma trận sinh đề thành công.'
        );
    }

    public function autoGenerate(AutoGenerateExamRequest $request): JsonResponse
    {
        Gate::authorize('create', Exam::class);

        $result = $this->examService->autoGenerate($request->user(), $request->validated());

        if (is_array($result)) {
            return $this->createdResponse(
                [
                    'count' => count($result),
                    'exams' => ExamResource::collection($result),
                ],
                'Đã trộn và tạo '.count($result).' mã đề thi tự động thành công.'
            );
        }

        return $this->createdResponse(
            new ExamResource($result),
            'Tạo và trộn đề thi tự động thành công.'
        );
    }

    public function importExcel(ImportExamExcelRequest $request, Exam $exam): JsonResponse
    {
        Gate::authorize('update', $exam);

        $validated = $request->validated();
        $result = $this->excelImportService->importIntoExam(
            $request->user(),
            $exam,
            $request->file('file'),
            isset($validated['chapter_id']) ? (int) $validated['chapter_id'] : null,
            (string) ($validated['mode'] ?? 'append')
        );

        return $this->createdResponse(
            [
                'imported_count' => $result['imported_count'],
                'exam' => new ExamResource($result['exam']),
            ],
            "Đã nhập {$result['imported_count']} câu hỏi từ file Excel vào đề thi."
        );
    }

    public function importWord(ImportExamWordRequest $request, Exam $exam): JsonResponse
    {
        Gate::authorize('update', $exam);

        $validated = $request->validated();
        $result = $this->wordImportService->importIntoExam(
            $request->user(),
            $exam,
            $request->file('file'),
            isset($validated['chapter_id']) ? (int) $validated['chapter_id'] : null,
            (string) ($validated['mode'] ?? 'append')
        );

        return $this->createdResponse(
            [
                'imported_count' => $result['imported_count'],
                'exam' => new ExamResource($result['exam']),
            ],
            "Đã nhập {$result['imported_count']} câu hỏi từ file Word vào đề thi."
        );
    }

    public function exportWord(Request $request, Exam $exam): BinaryFileResponse
    {
        Gate::authorize('view', $exam);

        $file = $this->documentExportService->exportExamWord(
            $exam,
            $request->only(['variant_count', 'shuffle_questions', 'shuffle_answers', 'include_answer_key'])
        );

        return response()
            ->download($file['path'], $file['filename'], ['Content-Type' => $file['mime']])
            ->deleteFileAfterSend(true);
    }

    public function exportExcel(Request $request, Exam $exam): BinaryFileResponse
    {
        Gate::authorize('view', $exam);

        $file = $this->documentExportService->exportExamExcel(
            $exam,
            $request->only(['variant_count', 'shuffle_questions', 'shuffle_answers'])
        );

        return response()
            ->download($file['path'], $file['filename'], ['Content-Type' => $file['mime']])
            ->deleteFileAfterSend(true);
    }
}
