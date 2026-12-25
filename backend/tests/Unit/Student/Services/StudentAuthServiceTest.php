<?php

namespace Tests\Unit\Student\Services;

use App\Models\User;
use App\Repositories\Contracts\UserRepositoryInterface;
use App\Services\StudentAuthService;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Laravel\Sanctum\NewAccessToken;
use Laravel\Sanctum\PersonalAccessToken;
use Mockery;
use Tests\TestCase;

class StudentAuthServiceTest extends TestCase
{
    public function test_registers_student_via_repository_and_issues_token(): void
    {
        $payload = [
            'name' => 'Nguyễn Văn An',
            'email' => 'sv001@huce.edu.vn',
            'student_code' => 'SV001',
            'password' => 'Password123',
        ];

        $user = Mockery::mock(User::class)->makePartial();
        $user->shouldReceive('createToken')
            ->once()
            ->with('student-auth')
            ->andReturn(new NewAccessToken(new PersonalAccessToken, 'fake-plain-token'));

        $repository = $this->mock(UserRepositoryInterface::class);
        $repository->shouldReceive('createStudent')
            ->once()
            ->with($payload)
            ->andReturn($user);

        $service = new StudentAuthService($repository);

        $result = $service->register($payload);

        $this->assertSame($user, $result['user']);
        $this->assertSame('fake-plain-token', $result['token']);
    }

    public function test_logs_in_active_student_with_matching_password_and_issues_token(): void
    {
        $user = Mockery::mock(User::class)->makePartial();
        $user->forceFill([
            'role' => 'student',
            'status' => 'active',
            'password' => Hash::make('Password123'),
        ]);
        $user->shouldReceive('createToken')
            ->once()
            ->with('student-auth')
            ->andReturn(new NewAccessToken(new PersonalAccessToken, 'student-token-123'));

        $repository = $this->mock(UserRepositoryInterface::class);
        $repository->shouldReceive('findByEmailOrStudentCode')
            ->once()
            ->with('sv001@huce.edu.vn')
            ->andReturn($user);

        $service = new StudentAuthService($repository);

        $result = $service->login('sv001@huce.edu.vn', 'Password123');

        $this->assertSame($user, $result['user']);
        $this->assertSame('student-token-123', $result['token']);
    }

    public function test_rejects_login_when_account_does_not_exist(): void
    {
        $repository = $this->mock(UserRepositoryInterface::class);
        $repository->shouldReceive('findByEmailOrStudentCode')
            ->once()
            ->with('missing@huce.edu.vn')
            ->andReturnNull();

        $service = new StudentAuthService($repository);

        try {
            $service->login('missing@huce.edu.vn', 'Password123');
            $this->fail('Expected ValidationException when account is not found.');
        } catch (ValidationException $exception) {
            $this->assertSame(
                ['Thông tin đăng nhập hoặc mật khẩu không chính xác.'],
                $exception->errors()['identifier'] ?? null,
            );
        }
    }

    public function test_rejects_login_when_password_is_wrong_and_does_not_issue_token(): void
    {
        $user = Mockery::mock(User::class)->makePartial();
        $user->forceFill([
            'role' => 'student',
            'status' => 'active',
            'password' => Hash::make('Password123'),
        ]);
        $user->shouldNotReceive('createToken');

        $repository = $this->mock(UserRepositoryInterface::class);
        $repository->shouldReceive('findByEmailOrStudentCode')
            ->once()
            ->with('sv001@huce.edu.vn')
            ->andReturn($user);

        $service = new StudentAuthService($repository);

        try {
            $service->login('sv001@huce.edu.vn', 'WrongPassword');
            $this->fail('Expected ValidationException when password does not match.');
        } catch (ValidationException $exception) {
            $this->assertSame(
                ['Thông tin đăng nhập hoặc mật khẩu không chính xác.'],
                $exception->errors()['identifier'] ?? null,
            );
        }
    }

    public function test_rejects_login_when_account_is_not_a_student(): void
    {
        $teacher = Mockery::mock(User::class)->makePartial();
        $teacher->forceFill([
            'role' => 'teacher',
            'status' => 'active',
            'password' => Hash::make('Password123'),
        ]);
        $teacher->shouldNotReceive('createToken');

        $repository = $this->mock(UserRepositoryInterface::class);
        $repository->shouldReceive('findByEmailOrStudentCode')
            ->once()
            ->with('teacher@huce.edu.vn')
            ->andReturn($teacher);

        $service = new StudentAuthService($repository);

        try {
            $service->login('teacher@huce.edu.vn', 'Password123');
            $this->fail('Expected ValidationException for non-student login.');
        } catch (ValidationException $exception) {
            $this->assertSame(
                ['Tài khoản này không thuộc cổng Sinh viên.'],
                $exception->errors()['identifier'] ?? null,
            );
        }
    }

    public function test_rejects_login_when_student_account_is_inactive(): void
    {
        $inactiveStudent = Mockery::mock(User::class)->makePartial();
        $inactiveStudent->forceFill([
            'role' => 'student',
            'status' => 'inactive',
            'password' => Hash::make('Password123'),
        ]);
        $inactiveStudent->shouldNotReceive('createToken');

        $repository = $this->mock(UserRepositoryInterface::class);
        $repository->shouldReceive('findByEmailOrStudentCode')
            ->once()
            ->with('locked@huce.edu.vn')
            ->andReturn($inactiveStudent);

        $service = new StudentAuthService($repository);

        try {
            $service->login('locked@huce.edu.vn', 'Password123');
            $this->fail('Expected ValidationException for inactive student.');
        } catch (ValidationException $exception) {
            $this->assertSame(
                ['Tài khoản của bạn hiện đang bị khóa hoặc chưa được kích hoạt.'],
                $exception->errors()['identifier'] ?? null,
            );
        }
    }

    public function test_logout_deletes_current_personal_access_token(): void
    {
        $token = Mockery::mock(PersonalAccessToken::class);
        $token->shouldReceive('delete')->once()->andReturnTrue();

        $user = Mockery::mock(User::class)->makePartial();
        $user->shouldReceive('currentAccessToken')->once()->andReturn($token);

        $repository = Mockery::mock(UserRepositoryInterface::class);
        $service = new StudentAuthService($repository);

        $service->logout($user);

        $this->addToAssertionCount(1);
    }

    public function test_logout_does_nothing_when_user_has_no_active_token(): void
    {
        $user = Mockery::mock(User::class)->makePartial();
        $user->shouldReceive('currentAccessToken')->once()->andReturnNull();

        $repository = Mockery::mock(UserRepositoryInterface::class);
        $service = new StudentAuthService($repository);

        $service->logout($user);

        $this->addToAssertionCount(1);
    }
}
