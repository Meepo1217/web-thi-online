<?php

namespace App\Http\Controllers\Api\V1\Teacher;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\ExamResultResource;
use App\Models\ExamResult;
use App\Models\ExamSession;
use App\Services\DocumentExportService;
use App\Services\TeacherResultService;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class TeacherResultController extends Controller
{
    use ApiResponse;

    public function __construct(
        private readonly TeacherResultService $teacherResultService,
        private readonly DocumentExportService $documentExportService
    ) {}

    public function sessions(Request $request): JsonResponse
    {
        Gate::authorize('viewAny', ExamResult::class);

        $sessions = $this->teacherResultService->paginateSessionSummaries(
            $request->user(),
            $request->only(['status', 'exam_id', 'search', 'per_page'])
        );

        return $this->paginatedResponse($sessions, 'Lấy tổng hợp kết quả theo ca thi thành công.');
    }

    public function sessionResults(Request $request, ExamSession $examSession): JsonResponse
    {
        Gate::authorize('viewAny', ExamResult::class);

        $results = $this->teacherResultService->paginateResultsBySession(
            $request->user(),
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

    public function exportSessionExcel(Request $request, ExamSession $examSession): BinaryFileResponse
    {
        Gate::authorize('viewAny', ExamResult::class);

        $file = $this->documentExportService->exportSessionResultsExcel(
            $request->user(),
            $examSession
        );

        return response()
            ->download($file['path'], $file['filename'], ['Content-Type' => $file['mime']])
            ->deleteFileAfterSend(true);
    }
}
