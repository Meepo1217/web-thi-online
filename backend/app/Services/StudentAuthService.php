<?php

namespace App\Services;

use App\Models\User;
use App\Repositories\Contracts\UserRepositoryInterface;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Laravel\Sanctum\PersonalAccessToken;

class StudentAuthService extends BaseService
{
    /**
     * Create a new student auth service instance.
     */
    public function __construct(
        private readonly UserRepositoryInterface $userRepository,
    ) {}

    /**
     * Register a new student account and issue an API access token.
     *
     * @param  array{name: string, email: string, password: string, student_code?: string|null}  $data
     * @return array{user: User, token: string}
     */
    public function register(array $data): array
    {
        $user = $this->userRepository->createStudent($data);
        $token = $user->createToken('student-auth')->plainTextToken;

        return [
            'user' => $user,
            'token' => $token,
        ];
    }

    /**
     * Authenticate a student by email or student code and issue an API access token.
     *
     * @return array{user: User, token: string}
     *
     * @throws ValidationException
     */
    public function login(string $identifier, string $password): array
    {
        $user = $this->userRepository->findByEmailOrStudentCode($identifier);

        if ($user === null || ! Hash::check($password, $user->password)) {
            throw ValidationException::withMessages([
                'identifier' => ['Thông tin đăng nhập hoặc mật khẩu không chính xác.'],
            ]);
        }

        if (! $user->isStudent()) {
            throw ValidationException::withMessages([
                'identifier' => ['Tài khoản này không thuộc cổng Sinh viên.'],
            ]);
        }

        if (! $user->isActive()) {
            throw ValidationException::withMessages([
                'identifier' => ['Tài khoản của bạn hiện đang bị khóa hoặc chưa được kích hoạt.'],
            ]);
        }

        $token = $user->createToken('student-auth')->plainTextToken;

        return [
            'user' => $user,
            'token' => $token,
        ];
    }

    /**
     * Revoke the currently active personal access token for the student.
     */
    public function logout(User $user): void
    {
        $accessToken = $user->currentAccessToken();

        if ($accessToken instanceof PersonalAccessToken) {
            $accessToken->delete();
        }
    }
}
