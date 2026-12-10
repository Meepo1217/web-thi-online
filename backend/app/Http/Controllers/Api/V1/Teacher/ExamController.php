<?php

namespace App\Http\Controllers\Api\V1\Teacher;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Teacher\AutoGenerateExamRequest;
use App\Http\Requests\Api\V1\Teacher\StoreExamRequest;
use App\Http\Requests\Api\V1\Teacher\SyncExamCriteriaRequest;
use App\Http\Requests\Api\V1\Teacher\SyncExamQuestionsRequest;
use App\Http\Requests\Api\V1\Teacher\UpdateExamRequest;
use App\Http\Requests\Api\V1\Teacher\UpdateExamStatusRequest;
use App\Http\Resources\Api\V1\ExamResource;
use App\Models\Exam;
use App\Services\ExamService;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class ExamController extends Controller
{
    use ApiResponse;

    public function __construct(
        private readonly ExamService $examService
    ) {}

    public function index(Request $request): JsonResponse
    {
        Gate::authorize('viewAny', Exam::class);

        $exams = $this->examService->paginate($request->only(['subject_id', 'status', 'search', 'per_page']));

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

        $exam = $this->examService->syncQuestions($exam, $request->validated('questions'));

        return $this->successResponse(
            new ExamResource($exam),
            'Cập nhật danh sách câu hỏi cho đề thi thành công.'
        );
    }

    public function syncCriteria(SyncExamCriteriaRequest $request, Exam $exam): JsonResponse
    {
        Gate::authorize('update', $exam);

        $exam = $this->examService->syncCriteria($exam, $request->validated('criteria'));

        return $this->successResponse(
            new ExamResource($exam),
            'Cập nhật ma trận sinh đề thành công.'
        );
    }

    public function autoGenerate(AutoGenerateExamRequest $request): JsonResponse
    {
        Gate::authorize('create', Exam::class);

        $exam = $this->examService->autoGenerate($request->user(), $request->validated());

        return $this->createdResponse(
            new ExamResource($exam),
            'Tạo và trộn đề thi tự động thành công.'
        );
    }
}
