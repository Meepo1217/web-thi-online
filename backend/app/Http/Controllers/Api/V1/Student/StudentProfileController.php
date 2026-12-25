<?php

namespace App\Http\Controllers\Api\V1\Student;

use App\Http\Controllers\Controller;
use App\Http\Requests\Student\UpdateStudentAvatarRequest;
use App\Http\Requests\Student\UpdateStudentPasswordRequest;
use App\Http\Requests\Student\UpdateStudentProfileRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use App\Services\StudentProfileService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class StudentProfileController extends Controller
{
    /**
     * Create a new student profile controller instance.
     */
    public function __construct(
        private readonly StudentProfileService $studentProfileService,
    ) {}

    /**
     * Get the profile of the authenticated student.
     */
    public function show(Request $request): JsonResponse
    {
        return $this->userResponse($this->currentStudent($request));
    }

    /**
     * Update the personal information of the authenticated student.
     */
    public function update(UpdateStudentProfileRequest $request): JsonResponse
    {
        /** @var array{name: string, phone?: string|null, date_of_birth?: string|null, gender?: string|null} $validated */
        $validated = $request->safe()->only(['name', 'phone', 'date_of_birth', 'gender']);

        $user = $this->studentProfileService->updateProfile($this->currentStudent($request), $validated);

        return $this->userResponse($user, 'Cập nhật thông tin cá nhân thành công.');
    }

    /**
     * Change the password of the authenticated student.
     */
    public function updatePassword(UpdateStudentPasswordRequest $request): JsonResponse
    {
        $this->studentProfileService->updatePassword(
            $this->currentStudent($request),
            $request->string('password')->toString(),
        );

        return response()->json([
            'status' => 'success',
            'message' => 'Đổi mật khẩu thành công.',
        ]);
    }

    /**
     * Upload a new avatar image for the authenticated student.
     */
    public function updateAvatar(UpdateStudentAvatarRequest $request): JsonResponse
    {
        $user = $this->studentProfileService->updateAvatar(
            $this->currentStudent($request),
            $request->file('avatar'),
        );

        return $this->userResponse($user, 'Cập nhật ảnh đại diện thành công.');
    }

    /**
     * Resolve the authenticated student (guaranteed by the "student" middleware).
     */
    private function currentStudent(Request $request): User
    {
        /** @var User $user */
        $user = $request->user();

        return $user;
    }

    /**
     * Build a standard JSON response that wraps the user resource.
     */
    private function userResponse(User $user, ?string $message = null): JsonResponse
    {
        $payload = [
            'status' => 'success',
            'data' => [
                'user' => new UserResource($user),
            ],
        ];

        if ($message !== null) {
            $payload['message'] = $message;
        }

        return response()->json($payload);
    }
}
