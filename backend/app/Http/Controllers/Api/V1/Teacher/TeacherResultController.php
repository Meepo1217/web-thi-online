<?php

namespace App\Http\Controllers\Api\V1\Teacher;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\ExamResultResource;
use App\Models\ExamResult;
use App\Models\ExamSession;
use App\Services\TeacherResultService;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class TeacherResultController extends Controller
{
    use ApiResponse;

    public function __construct(
        private readonly TeacherResultService $teacherResultService
    ) {}

    public function sessions(Request $request): JsonResponse
    {
        Gate::authorize('viewAny', ExamResult::class);

        $sessions = $this->teacherResultService->paginateSessionSummaries(
            $request->only(['status', 'exam_id', 'search', 'per_page'])
        );

        return $this->paginatedResponse($sessions, 'Lấy tổng hợp kết quả theo ca thi thành công.');
    }

    public function sessionResults(Request $request, ExamSession $examSession): JsonResponse
    {
        Gate::authorize('viewAny', ExamResult::class);

        $results = $this->teacherResultService->paginateResultsBySession(
            $examSession,
            $request->only(['status', 'has_violations', 'search', 'per_page'])
        );

        return $this->paginatedResponse(
            ExamResultResource::collection($results),
            'Lấy danh sách bài làm của ca thi thành công.'
        );
    }

    public function show(ExamResult $examResult): JsonResponse
    {
        Gate::authorize('view', $examResult);

        $detail = $this->teacherResultService->getResultDetail($examResult);

        return $this->successResponse([
            'result' => new ExamResultResource($detail['result']),
            'summary' => $detail['summary'],
            'questions' => $detail['questions'],
        ], 'Lấy chi tiết bài làm thành công.');
    }
}
