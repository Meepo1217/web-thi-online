<?php

namespace App\Http\Controllers\Api\V1\Teacher;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Student\RecordViolationRequest;
use App\Http\Requests\Api\V1\Teacher\DisqualifyStudentRequest;
use App\Http\Requests\Api\V1\Teacher\WarnStudentRequest;
use App\Http\Resources\Api\V1\ExamResultResource;
use App\Http\Resources\Api\V1\ExamViolationResource;
use App\Models\ExamResult;
use App\Models\ExamSession;
use App\Services\AntiCheatingService;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class ExamViolationController extends Controller
{
    use ApiResponse;

    public function __construct(
        private readonly AntiCheatingService $antiCheatingService
    ) {}

    /**
     * Endpoint phía thí sinh gửi sự kiện vi phạm lên hệ thống.
     */
    public function record(RecordViolationRequest $request, ExamResult $examResult): JsonResponse
    {
        $payload = $this->antiCheatingService->recordViolation(
            $request->user(),
            $examResult,
            (string) $request->validated('type'),
            $request->validated('detail'),
            $request->ip(),
            $request->userAgent()
        );

        $message = $payload['force_submitted']
            ? 'Bài thi đã được tự động thu bài theo quy chế chống gian lận.'
            : ($payload['debounced']
                ? 'Hành vi vi phạm vừa được ghi nhận trước đó.'
                : 'Đã ghi nhận hành vi vi phạm vào nhật ký phòng thi.');

        return $this->successResponse([
            'recorded' => $payload['recorded'],
            'debounced' => $payload['debounced'],
            'violation' => $payload['violation'] ? new ExamViolationResource($payload['violation']) : null,
            'violation_count' => $payload['violation_count'],
            'max_violations' => $payload['max_violations'],
            'estimated_penalty_percent' => $payload['estimated_penalty_percent'],
            'violation_penalty_mode' => $payload['violation_penalty_mode'],
            'force_submitted' => $payload['force_submitted'],
            'reason' => $payload['reason'],
            'result' => new ExamResultResource($payload['result']),
        ], $message);
    }

    /**
     * Giám sát trực tiếp phòng thi (Giảng viên / Admin).
     */
    public function monitor(ExamSession $examSession): JsonResponse
    {
        Gate::authorize('monitor', $examSession);

        $snapshot = $this->antiCheatingService->getSessionMonitorSnapshot($examSession);

        return $this->successResponse($snapshot, 'Lấy dữ liệu giám sát phòng thi thành công.');
    }

    /**
     * Xem toàn bộ nhật ký vi phạm của 1 bài làm thí sinh.
     */
    public function indexByResult(ExamResult $examResult): JsonResponse
    {
        Gate::authorize('view', $examResult);

        $violations = $this->antiCheatingService->getResultViolations($examResult);

        return $this->successResponse([
            'result_id' => $examResult->id,
            'violation_count' => $examResult->violation_count,
            'raw_score' => $examResult->raw_score !== null ? (float) $examResult->raw_score : null,
            'penalty_percent' => $examResult->penalty_percent !== null ? (float) $examResult->penalty_percent : 0.0,
            'score' => $examResult->score !== null ? (float) $examResult->score : null,
            'violations' => ExamViolationResource::collection($violations),
        ], 'Lấy nhật ký vi phạm của thí sinh thành công.');
    }

    /**
     * Giám thị gửi cảnh báo nhắc nhở thí sinh.
     */
    public function warn(WarnStudentRequest $request, ExamResult $examResult): JsonResponse
    {
        Gate::authorize('view', $examResult);

        $violation = $this->antiCheatingService->warnStudent(
            $request->user(),
            $examResult,
            (string) $request->validated('message')
        );

        return $this->createdResponse(
            new ExamViolationResource($violation),
            'Đã gửi cảnh báo vi phạm đến thí sinh.'
        );
    }

    /**
     * Giám thị đình chỉ thi & chốt điểm (chọn 0 điểm luôn hoặc chấm theo % phạt vi phạm).
     */
    public function disqualify(DisqualifyStudentRequest $request, ExamResult $examResult): JsonResponse
    {
        Gate::authorize('view', $examResult);

        $zeroScore = $request->has('zero_score')
            ? $request->boolean('zero_score')
            : true;

        $updated = $this->antiCheatingService->disqualifyStudent(
            $request->user(),
            $examResult,
            (string) $request->validated('reason'),
            $zeroScore
        );

        return $this->successResponse(
            new ExamResultResource($updated),
            $zeroScore
                ? 'Đã đình chỉ thí sinh và chốt 0.00 điểm.'
                : 'Đã đình chỉ thí sinh và chốt điểm theo tỷ lệ phạt vi phạm.'
        );
    }

    /**
     * Giám thị thu bài trực tiếp 1 thí sinh đang làm dở và chấm điểm ngay.
     */
    public function collect(Request $request, ExamResult $examResult): JsonResponse
    {
        Gate::authorize('view', $examResult);

        $updated = $this->antiCheatingService->collectAttempt(
            $request->user(),
            $examResult
        );

        return $this->successResponse(
            new ExamResultResource($updated),
            'Đã thu bài và chấm điểm cho thí sinh.'
        );
    }
}
