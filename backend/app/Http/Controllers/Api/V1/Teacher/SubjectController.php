<?php

namespace App\Http\Controllers\Api\V1\Teacher;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Teacher\StoreSubjectRequest;
use App\Http\Requests\Api\V1\Teacher\UpdateSubjectRequest;
use App\Http\Resources\Api\V1\SubjectResource;
use App\Models\Subject;
use App\Services\SubjectService;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class SubjectController extends Controller
{
    use ApiResponse;

    public function __construct(
        private readonly SubjectService $subjectService
    ) {}

    public function index(Request $request): JsonResponse
    {
        Gate::authorize('viewAny', Subject::class);
        $subjects = $this->subjectService->paginate(
            $request->user(),
            $request->only(['search', 'per_page'])
        );

        return $this->paginatedResponse(
            SubjectResource::collection($subjects),
            'Lấy danh sách môn học thành công.'
        );
    }

    public function store(StoreSubjectRequest $request): JsonResponse
    {
        Gate::authorize('create', Subject::class);
        $subject = $this->subjectService->create($request->validated());

        return $this->createdResponse(
            new SubjectResource($subject),
            'Tạo môn học thành công.'
        );
    }

    public function show(Request $request, Subject $subject): JsonResponse
    {
        Gate::authorize('view', $subject);
        $subject = $this->subjectService->getDetail($request->user(), $subject);

        return $this->successResponse(
            new SubjectResource($subject),
            'Lấy chi tiết môn học thành công.'
        );
    }

    public function update(UpdateSubjectRequest $request, Subject $subject): JsonResponse
    {
        Gate::authorize('update', $subject);
        $subject = $this->subjectService->update($subject, $request->validated());

        return $this->successResponse(
            new SubjectResource($subject),
            'Cập nhật môn học thành công.'
        );
    }

    public function destroy(Subject $subject): JsonResponse
    {
        Gate::authorize('delete', $subject);
        $this->subjectService->delete($subject);

        return $this->successResponse(null, 'Xóa môn học thành công.');
    }
}
