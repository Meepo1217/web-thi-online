<?php

namespace App\Http\Controllers\Api\V1\Teacher;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\StudentResource;
use App\Models\User;
use App\Services\StudentService;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class StudentController extends Controller
{
    use ApiResponse;

    public function __construct(
        private readonly StudentService $studentService
    ) {}

    public function index(Request $request): JsonResponse
    {
        Gate::authorize('viewAny', User::class);

        $students = $this->studentService->paginate($request->only(['search', 'status', 'per_page']));

        return $this->paginatedResponse(
            StudentResource::collection($students),
            'Lấy danh sách sinh viên thành công.'
        );
    }

    public function show(User $student): JsonResponse
    {
        $student = $this->studentService->getDetail($student);

        Gate::authorize('view', $student);

        return $this->successResponse(
            new StudentResource($student),
            'Lấy thông tin sinh viên thành công.'
        );
    }
}
