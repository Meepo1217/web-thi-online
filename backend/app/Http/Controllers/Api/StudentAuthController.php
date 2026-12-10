<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\StudentLoginRequest;
use App\Http\Requests\Auth\StudentRegisterRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use App\Services\StudentAuthService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class StudentAuthController extends Controller
{
    /**
     * Create a new student auth controller instance.
     */
    public function __construct(
        private readonly StudentAuthService $studentAuthService,
    ) {}

    /**
     * Register a new student account and return an API token.
     */
    public function register(StudentRegisterRequest $request): JsonResponse
    {
        /** @var array{name: string, email: string, student_code: string, password: string} $validated */
        $validated = $request->safe()->only([
            'name',
            'email',
            'student_code',
            'password',
        ]);

        $result = $this->studentAuthService->register($validated);

        return response()->json([
            'status' => 'success',
            'message' => 'Đăng ký tài khoản sinh viên thành công.',
            'data' => [
                'user' => new UserResource($result['user']),
                'token' => $result['token'],
                'token_type' => 'Bearer',
            ],
        ], 201);
    }

    /**
     * Authenticate an existing student account and return an API token.
     */
    public function login(StudentLoginRequest $request): JsonResponse
    {
        $result = $this->studentAuthService->login(
            $request->string('identifier')->toString(),
            $request->string('password')->toString(),
        );

        return response()->json([
            'status' => 'success',
            'message' => 'Đăng nhập thành công.',
            'data' => [
                'user' => new UserResource($result['user']),
                'token' => $result['token'],
                'token_type' => 'Bearer',
            ],
        ]);
    }

    /**
     * Get the currently authenticated student profile.
     */
    public function me(Request $request): JsonResponse
    {
        $user = $request->user();

        if (! $user instanceof User || ! $user->isStudent() || ! $user->isActive()) {
            return response()->json([
                'status' => 'error',
                'message' => 'Tài khoản không có quyền truy cập cổng Sinh viên.',
            ], 403);
        }

        return response()->json([
            'status' => 'success',
            'data' => [
                'user' => new UserResource($user),
            ],
        ]);
    }

    /**
     * Revoke the current access token for the authenticated student.
     */
    public function logout(Request $request): JsonResponse
    {
        $user = $request->user();

        if ($user instanceof User) {
            $this->studentAuthService->logout($user);
        }

        return response()->json([
            'status' => 'success',
            'message' => 'Đăng xuất thành công.',
        ]);
    }
}
