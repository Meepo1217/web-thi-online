<?php

namespace App\Http\Controllers\Api\V1\Teacher;

use App\Http\Controllers\Controller;
use App\Services\TeacherDashboardService;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TeacherDashboardController extends Controller
{
    use ApiResponse;

    public function __construct(
        private readonly TeacherDashboardService $teacherDashboardService
    ) {}

    public function index(Request $request): JsonResponse
    {
        return $this->successResponse(
            $this->teacherDashboardService->getOverview($request->user()),
            'Lấy dữ liệu tổng quan giảng viên thành công.'
        );
    }
}
