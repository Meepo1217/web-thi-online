<?php

namespace App\Http\Controllers\Api\V1\Teacher;

use App\Http\Controllers\Controller;
use App\Services\TeacherDashboardService;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;

class TeacherDashboardController extends Controller
{
    use ApiResponse;

    public function __construct(
        private readonly TeacherDashboardService $teacherDashboardService
    ) {}

    public function index(): JsonResponse
    {
        return $this->successResponse(
            $this->teacherDashboardService->getOverview(),
            'Lấy dữ liệu tổng quan giảng viên thành công.'
        );
    }
}
