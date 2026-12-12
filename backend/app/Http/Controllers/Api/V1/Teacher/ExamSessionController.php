<?php

namespace App\Http\Controllers\Api\V1\Teacher;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Teacher\ExtendExamSessionRequest;
use App\Http\Requests\Api\V1\Teacher\StoreExamSessionRequest;
use App\Http\Requests\Api\V1\Teacher\UpdateExamSessionRequest;
use App\Http\Resources\Api\V1\ExamSessionResource;
use App\Models\ExamSession;
use App\Services\ExamSessionService;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class ExamSessionController extends Controller
{
    use ApiResponse;

    public function __construct(
        private readonly ExamSessionService $examSessionService
    ) {}

    public function index(Request $request): JsonResponse
    {
        Gate::authorize('viewAny', ExamSession::class);

        $sessions = $this->examSessionService->paginate(
            $request->user(),
            $request->only(['status', 'session_type', 'exam_id', 'search', 'created_by', 'per_page'])
        );

        return $this->paginatedResponse(
            ExamSessionResource::collection($sessions),
            'Lấy danh sách ca thi thành công.'
        );
    }

    public function store(StoreExamSessionRequest $request): JsonResponse
    {
        Gate::authorize('create', ExamSession::class);

        $session = $this->examSessionService->create($request->user(), $request->validated());

        return $this->createdResponse(
            new ExamSessionResource($session),
            'Tạo ca thi thành công.'
        );
    }

    public function show(ExamSession $examSession): JsonResponse
    {
        Gate::authorize('view', $examSession);

        $session = $this->examSessionService->getDetail($examSession);

        return $this->successResponse(
            new ExamSessionResource($session),
            'Lấy chi tiết ca thi thành công.'
        );
    }

    public function update(UpdateExamSessionRequest $request, ExamSession $examSession): JsonResponse
    {
        Gate::authorize('update', $examSession);

        $session = $this->examSessionService->update($request->user(), $examSession, $request->validated());

        return $this->successResponse(
            new ExamSessionResource($session),
            'Cập nhật ca thi thành công.'
        );
    }

    public function extendTime(ExtendExamSessionRequest $request, ExamSession $examSession): JsonResponse
    {
        Gate::authorize('update', $examSession);

        $extraMinutes = (int) $request->validated('extra_minutes');
        $session = $this->examSessionService->extendTime($examSession, $extraMinutes);

        return $this->successResponse(
            new ExamSessionResource($session),
            "Đã gia hạn thêm {$extraMinutes} phút cho ca thi."
        );
    }

    public function forceEnd(ExamSession $examSession): JsonResponse
    {
        Gate::authorize('update', $examSession);

        $result = $this->examSessionService->forceEnd($examSession);

        return $this->successResponse([
            'session' => new ExamSessionResource($result['session']),
            'auto_submitted_count' => $result['auto_submitted_count'],
        ], "Đã kết thúc ca thi và tự động thu {$result['auto_submitted_count']} bài đang làm.");
    }

    public function destroy(ExamSession $examSession): JsonResponse
    {
        Gate::authorize('delete', $examSession);

        $this->examSessionService->delete($examSession);

        return $this->successResponse(null, 'Xóa ca thi thành công.');
    }
}
