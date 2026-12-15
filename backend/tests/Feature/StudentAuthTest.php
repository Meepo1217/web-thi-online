<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class StudentAuthTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Provide invalid registration payloads alongside expected validation errors.
     *
     * @return array<string, array{payload: array<string, string>, errorField: string, errorMessage: string}>
     */
    public static function invalidRegistrationDataProvider(): array
    {
        return [
            'invalid email format' => [
                'payload' => [
                    'name' => 'Nguyễn Văn An',
                    'email' => 'not-an-email',
                    'student_code' => '21020015',
                    'password' => 'Password123',
                    'password_confirmation' => 'Password123',
                ],
                'errorField' => 'email',
                'errorMessage' => 'Địa chỉ email không đúng định dạng.',
            ],
            'password shorter than 8 characters' => [
                'payload' => [
                    'name' => 'Nguyễn Văn An',
                    'email' => 'sv21020015@eduquiz.vn',
                    'student_code' => '21020015',
                    'password' => '1234567',
                    'password_confirmation' => '1234567',
                ],
                'errorField' => 'password',
                'errorMessage' => 'Mật khẩu phải có ít nhất 8 ký tự.',
            ],
            'password confirmation mismatch' => [
                'payload' => [
                    'name' => 'Nguyễn Văn An',
                    'email' => 'sv21020015@eduquiz.vn',
                    'student_code' => '21020015',
                    'password' => 'Password123',
                    'password_confirmation' => 'Different123',
                ],
                'errorField' => 'password',
                'errorMessage' => 'Mật khẩu xác nhận không khớp.',
            ],
        ];
    }

    public function test_valid_student_registration_creates_account_and_returns_201(): void
    {
        $payload = [
            'name' => '  Nguyễn Văn An  ',
            'email' => '  SV21020015@EDUQUIZ.VN  ',
            'student_code' => '  sv21020015  ',
            'password' => 'Password123',
            'password_confirmation' => 'Password123',
            'role' => 'admin',
            'status' => 'inactive',
        ];

        $response = $this->postJson('/api/auth/register', $payload);

        $response->assertCreated()
            ->assertJsonPath('status', 'success')
            ->assertJsonPath('data.user.name', 'Nguyễn Văn An')
            ->assertJsonPath('data.user.email', 'sv21020015@eduquiz.vn')
            ->assertJsonPath('data.user.student_code', 'SV21020015')
            ->assertJsonPath('data.user.role', 'student')
            ->assertJsonPath('data.user.status', 'active')
            ->assertJsonPath('data.token_type', 'Bearer')
            ->assertJsonMissingPath('data.user.password');

        $this->assertNotEmpty($response->json('data.token'));
        $this->assertDatabaseHas('users', [
            'email' => 'sv21020015@eduquiz.vn',
            'student_code' => 'SV21020015',
            'role' => 'student',
            'status' => 'active',
        ]);
        $this->assertDatabaseCount('personal_access_tokens', 1);

        $createdUser = User::query()->where('email', 'sv21020015@eduquiz.vn')->firstOrFail();
        $this->assertTrue(Hash::check('Password123', $createdUser->password));
    }

    public function test_returns_422_when_required_registration_fields_are_missing(): void
    {
        $response = $this->postJson('/api/auth/register', []);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['name', 'email', 'student_code', 'password']);

        $this->assertDatabaseCount('users', 0);
    }

    /**
     * @param  array<string, string>  $payload
     */
    #[DataProvider('invalidRegistrationDataProvider')]
    public function test_returns_422_for_invalid_registration_payload(
        array $payload,
        string $errorField,
        string $errorMessage,
    ): void {
        $response = $this->postJson('/api/auth/register', $payload);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors([$errorField => $errorMessage]);

        $this->assertDatabaseCount('users', 0);
    }

    public function test_returns_422_when_registration_email_already_exists(): void
    {
        User::factory()->student('SV100001')->create([
            'email' => 'existing@eduquiz.vn',
        ]);

        $response = $this->postJson('/api/auth/register', [
            'name' => 'Sinh Viên Mới',
            'email' => 'EXISTING@EDUQUIZ.VN',
            'student_code' => 'SV200002',
            'password' => 'Password123',
            'password_confirmation' => 'Password123',
        ]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['email' => 'Email này đã được đăng ký.']);

        $this->assertDatabaseCount('users', 1);
    }

    public function test_returns_422_when_registration_student_code_already_exists(): void
    {
        User::factory()->student('SV21020015')->create([
            'email' => 'first@eduquiz.vn',
        ]);

        $response = $this->postJson('/api/auth/register', [
            'name' => 'Sinh Viên Thứ Hai',
            'email' => 'second@eduquiz.vn',
            'student_code' => 'sv21020015',
            'password' => 'Password123',
            'password_confirmation' => 'Password123',
        ]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['student_code' => 'Mã số sinh viên này đã được đăng ký.']);

        $this->assertDatabaseCount('users', 1);
    }

    public function test_student_can_login_with_email_and_receives_token(): void
    {
        $student = User::factory()->student('21020015')->create([
            'email' => 'sv21020015@eduquiz.vn',
            'password' => 'Password123',
        ]);

        $response = $this->postJson('/api/auth/login', [
            'identifier' => 'SV21020015@EDUQUIZ.VN',
            'password' => 'Password123',
        ]);

        $response->assertOk()
            ->assertJsonPath('status', 'success')
            ->assertJsonPath('data.user.id', $student->id)
            ->assertJsonPath('data.user.email', 'sv21020015@eduquiz.vn')
            ->assertJsonPath('data.user.student_code', '21020015')
            ->assertJsonPath('data.user.role', 'student')
            ->assertJsonPath('data.token_type', 'Bearer')
            ->assertJsonMissingPath('data.user.password');

        $this->assertNotEmpty($response->json('data.token'));
        $this->assertDatabaseCount('personal_access_tokens', 1);
    }

    public function test_student_can_login_with_student_code_and_receives_token(): void
    {
        $student = User::factory()->student('SV21020099')->create([
            'email' => 'sv21020099@eduquiz.vn',
            'password' => 'Password123',
        ]);

        $response = $this->postJson('/api/auth/login', [
            'identifier' => 'sv21020099',
            'password' => 'Password123',
        ]);

        $response->assertOk()
            ->assertJsonPath('data.user.id', $student->id)
            ->assertJsonPath('data.user.student_code', 'SV21020099')
            ->assertJsonPath('data.token_type', 'Bearer');

        $this->assertNotEmpty($response->json('data.token'));
        $this->assertDatabaseCount('personal_access_tokens', 1);
    }

    public function test_returns_422_when_login_password_is_incorrect(): void
    {
        User::factory()->student('21020015')->create([
            'email' => 'sv21020015@eduquiz.vn',
            'password' => 'Password123',
        ]);

        $response = $this->postJson('/api/auth/login', [
            'identifier' => 'sv21020015@eduquiz.vn',
            'password' => 'WrongPassword',
        ]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors([
                'identifier' => 'Thông tin đăng nhập hoặc mật khẩu không chính xác.',
            ]);

        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_returns_422_when_non_student_attempts_student_login(): void
    {
        User::factory()->teacher()->create([
            'email' => 'teacher@eduquiz.vn',
            'password' => 'Password123',
        ]);

        $response = $this->postJson('/api/auth/login', [
            'identifier' => 'teacher@eduquiz.vn',
            'password' => 'Password123',
        ]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors([
                'identifier' => 'Tài khoản này không thuộc cổng Sinh viên.',
            ]);

        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_returns_422_when_inactive_student_attempts_login(): void
    {
        User::factory()->student('21020088')->inactive()->create([
            'email' => 'locked@eduquiz.vn',
            'password' => 'Password123',
        ]);

        $response = $this->postJson('/api/auth/login', [
            'identifier' => 'locked@eduquiz.vn',
            'password' => 'Password123',
        ]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors([
                'identifier' => 'Tài khoản của bạn hiện đang bị khóa hoặc chưa được kích hoạt.',
            ]);

        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_authenticated_student_can_fetch_profile_via_me_endpoint(): void
    {
        $student = User::factory()->student('21020015')->create([
            'name' => 'Nguyễn Văn An',
            'email' => 'sv21020015@eduquiz.vn',
        ]);
        $token = $student->createToken('student-auth')->plainTextToken;

        $response = $this->withToken($token)->getJson('/api/auth/me');

        $response->assertOk()
            ->assertJsonPath('status', 'success')
            ->assertJsonPath('data.user.id', $student->id)
            ->assertJsonPath('data.user.email', 'sv21020015@eduquiz.vn')
            ->assertJsonPath('data.user.student_code', '21020015')
            ->assertJsonMissingPath('data.user.password');
    }

    public function test_returns_401_when_unauthenticated_user_requests_me_endpoint(): void
    {
        $response = $this->getJson('/api/auth/me');

        $response->assertUnauthorized();
    }

    public function test_returns_403_when_non_student_requests_me_endpoint(): void
    {
        $teacher = User::factory()->teacher()->create();
        Sanctum::actingAs($teacher);

        $response = $this->getJson('/api/auth/me');

        $response->assertForbidden();
    }

    public function test_authenticated_student_can_logout_and_revokes_current_token(): void
    {
        $student = User::factory()->student('21020015')->create();
        $token = $student->createToken('student-auth')->plainTextToken;

        $response = $this->withToken($token)->postJson('/api/auth/logout');

        $response->assertOk()
            ->assertJsonPath('status', 'success')
            ->assertJsonPath('message', 'Đăng xuất thành công.');

        $this->assertDatabaseCount('personal_access_tokens', 0);

        $this->app['auth']->forgetGuards();
        $this->withToken($token)->getJson('/api/auth/me')->assertUnauthorized();
    }

    public function test_returns_429_when_student_login_attempts_exceed_rate_limit(): void
    {
        User::factory()->student('21020077')->create([
            'email' => 'ratelimit@eduquiz.vn',
            'password' => 'Password123',
        ]);

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->postJson('/api/auth/login', [
                'identifier' => 'ratelimit@eduquiz.vn',
                'password' => 'WrongPassword',
            ])->assertUnprocessable();
        }

        $this->postJson('/api/auth/login', [
            'identifier' => 'ratelimit@eduquiz.vn',
            'password' => 'WrongPassword',
        ])->assertTooManyRequests();
    }
}
