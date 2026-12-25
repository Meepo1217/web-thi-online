<?php

namespace Tests\Feature\Student;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class StudentProfileTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Provide all student profile API endpoints.
     *
     * @return array<string, array{method: string, uri: string}>
     */
    public static function profileEndpointsProvider(): array
    {
        return [
            'show profile' => ['method' => 'GET', 'uri' => '/api/student/profile'],
            'update profile' => ['method' => 'PUT', 'uri' => '/api/student/profile'],
            'update password' => ['method' => 'PUT', 'uri' => '/api/student/profile/password'],
            'update avatar' => ['method' => 'POST', 'uri' => '/api/student/profile/avatar'],
        ];
    }

    /**
     * Provide unauthorized user roles/statuses across all student profile endpoints.
     *
     * @return array<string, array{accountType: string, method: string, uri: string}>
     */
    public static function unauthorizedUsersAndEndpointsProvider(): array
    {
        $cases = [];
        $accountTypes = ['teacher', 'admin', 'inactive_student'];

        foreach ($accountTypes as $accountType) {
            foreach (self::profileEndpointsProvider() as $endpointLabel => $endpoint) {
                $cases["{$accountType} on {$endpointLabel}"] = [
                    'accountType' => $accountType,
                    'method' => $endpoint['method'],
                    'uri' => $endpoint['uri'],
                ];
            }
        }

        return $cases;
    }

    /**
     * Provide avatar column values and their expected resolved public URLs.
     *
     * @return array<string, array{storedAvatar: ?string, expectedAvatarUrl: ?string}>
     */
    public static function avatarUrlResolutionProvider(): array
    {
        return [
            'null avatar' => [
                'storedAvatar' => null,
                'expectedAvatarUrl' => null,
            ],
            'empty avatar string' => [
                'storedAvatar' => '',
                'expectedAvatarUrl' => null,
            ],
            'external https avatar URL' => [
                'storedAvatar' => 'https://cdn.example.com/avatars/student.png',
                'expectedAvatarUrl' => 'https://cdn.example.com/avatars/student.png',
            ],
        ];
    }

    /**
     * Provide invalid profile update payloads alongside expected validation errors.
     *
     * @return array<string, array{payload: array<string, mixed>, errorField: string, errorMessage: string}>
     */
    public static function invalidProfileDataProvider(): array
    {
        return [
            'missing name' => [
                'payload' => [
                    'phone' => '0912345678',
                ],
                'errorField' => 'name',
                'errorMessage' => 'Vui lòng nhập họ và tên.',
            ],
            'whitespace only name' => [
                'payload' => [
                    'name' => '   ',
                ],
                'errorField' => 'name',
                'errorMessage' => 'Vui lòng nhập họ và tên.',
            ],
            'name exceeding 255 characters' => [
                'payload' => [
                    'name' => str_repeat('a', 256),
                ],
                'errorField' => 'name',
                'errorMessage' => 'Họ và tên không được vượt quá 255 ký tự.',
            ],
            'phone shorter than 8 characters' => [
                'payload' => [
                    'name' => 'Nguyễn Văn An',
                    'phone' => '0912345',
                ],
                'errorField' => 'phone',
                'errorMessage' => 'Số điện thoại không hợp lệ (8–20 chữ số).',
            ],
            'phone containing alphabetic characters' => [
                'payload' => [
                    'name' => 'Nguyễn Văn An',
                    'phone' => '0912abc678',
                ],
                'errorField' => 'phone',
                'errorMessage' => 'Số điện thoại không hợp lệ (8–20 chữ số).',
            ],
            'phone exceeding 20 characters' => [
                'payload' => [
                    'name' => 'Nguyễn Văn An',
                    'phone' => '012345678901234567890',
                ],
                'errorField' => 'phone',
                'errorMessage' => 'Số điện thoại không được vượt quá 20 ký tự.',
            ],
            'invalid date_of_birth format' => [
                'payload' => [
                    'name' => 'Nguyễn Văn An',
                    'date_of_birth' => '15/08/2004',
                ],
                'errorField' => 'date_of_birth',
                'errorMessage' => 'Ngày sinh không đúng định dạng (YYYY-MM-DD).',
            ],
            'future date_of_birth' => [
                'payload' => [
                    'name' => 'Nguyễn Văn An',
                    'date_of_birth' => '2026-12-10',
                ],
                'errorField' => 'date_of_birth',
                'errorMessage' => 'Ngày sinh không được lớn hơn ngày hiện tại.',
            ],
            'invalid gender value' => [
                'payload' => [
                    'name' => 'Nguyễn Văn An',
                    'gender' => 'unknown',
                ],
                'errorField' => 'gender',
                'errorMessage' => 'Giới tính không hợp lệ.',
            ],
        ];
    }

    /**
     * Provide invalid password update payloads alongside expected validation errors.
     *
     * @return array<string, array{payload: array<string, string>, errorField: string, errorMessage: string}>
     */
    public static function invalidPasswordDataProvider(): array
    {
        return [
            'incorrect current password' => [
                'payload' => [
                    'current_password' => 'WrongPassword123',
                    'password' => 'NewPassword123',
                    'password_confirmation' => 'NewPassword123',
                ],
                'errorField' => 'current_password',
                'errorMessage' => 'Mật khẩu hiện tại không chính xác.',
            ],
            'new password shorter than 8 characters' => [
                'payload' => [
                    'current_password' => 'OldPassword123',
                    'password' => '1234567',
                    'password_confirmation' => '1234567',
                ],
                'errorField' => 'password',
                'errorMessage' => 'Mật khẩu mới phải có ít nhất 8 ký tự.',
            ],
            'password confirmation mismatch' => [
                'payload' => [
                    'current_password' => 'OldPassword123',
                    'password' => 'NewPassword123',
                    'password_confirmation' => 'Different123',
                ],
                'errorField' => 'password',
                'errorMessage' => 'Xác nhận mật khẩu mới không khớp.',
            ],
            'new password identical to current password' => [
                'payload' => [
                    'current_password' => 'OldPassword123',
                    'password' => 'OldPassword123',
                    'password_confirmation' => 'OldPassword123',
                ],
                'errorField' => 'password',
                'errorMessage' => 'Mật khẩu mới phải khác mật khẩu hiện tại.',
            ],
        ];
    }

    /**
     * Provide supported avatar image filenames.
     *
     * @return array<string, array{filename: string}>
     */
    public static function supportedAvatarExtensionsProvider(): array
    {
        return [
            'jpg image' => ['filename' => 'avatar.jpg'],
            'png image' => ['filename' => 'avatar.png'],
            'webp image' => ['filename' => 'avatar.webp'],
        ];
    }

    #[DataProvider('profileEndpointsProvider')]
    public function test_returns_401_when_unauthenticated_user_requests_profile_endpoint(
        string $method,
        string $uri,
    ): void {
        $response = $this->json($method, $uri);

        $response->assertUnauthorized();
    }

    #[DataProvider('unauthorizedUsersAndEndpointsProvider')]
    public function test_returns_403_when_non_student_or_inactive_user_requests_profile_endpoint(
        string $accountType,
        string $method,
        string $uri,
    ): void {
        $user = match ($accountType) {
            'teacher' => User::factory()->teacher()->create(),
            'admin' => User::factory()->create(['role' => 'admin', 'student_code' => null]),
            default => User::factory()->student('21020088')->inactive()->create(),
        };
        $token = $user->createToken('test-token')->plainTextToken;

        $response = $this->withToken($token)->json($method, $uri);

        $response->assertForbidden()
            ->assertJsonPath('status', 'error')
            ->assertJsonPath('message', 'Tài khoản không có quyền truy cập cổng Sinh viên.');
    }

    public function test_authenticated_student_can_fetch_profile_with_local_avatar_url(): void
    {
        $student = User::factory()->student('21020015')->create([
            'name' => 'Nguyễn Văn An',
            'email' => 'sv21020015@eduquiz.vn',
            'phone' => '0912345678',
            'gender' => 'male',
            'date_of_birth' => '2004-08-15',
            'avatar' => 'avatars/existing.jpg',
        ]);
        $token = $student->createToken('student-auth')->plainTextToken;

        $response = $this->withToken($token)->getJson('http://127.0.0.1:8001/api/student/profile');

        $response->assertOk()
            ->assertJsonPath('status', 'success')
            ->assertJsonPath('data.user.id', $student->id)
            ->assertJsonPath('data.user.name', 'Nguyễn Văn An')
            ->assertJsonPath('data.user.email', 'sv21020015@eduquiz.vn')
            ->assertJsonPath('data.user.student_code', '21020015')
            ->assertJsonPath('data.user.role', 'student')
            ->assertJsonPath('data.user.status', 'active')
            ->assertJsonPath('data.user.phone', '0912345678')
            ->assertJsonPath('data.user.avatar', 'avatars/existing.jpg')
            ->assertJsonPath('data.user.avatar_url', 'http://127.0.0.1:8001/storage/avatars/existing.jpg')
            ->assertJsonPath('data.user.gender', 'male')
            ->assertJsonPath('data.user.date_of_birth', '2004-08-15')
            ->assertJsonMissingPath('data.user.password')
            ->assertJsonMissingPath('data.user.remember_token');
    }

    #[DataProvider('avatarUrlResolutionProvider')]
    public function test_profile_response_resolves_avatar_url_for_missing_and_external_avatars(
        ?string $storedAvatar,
        ?string $expectedAvatarUrl,
    ): void {
        $student = User::factory()->student('21020016')->create([
            'avatar' => $storedAvatar,
        ]);
        $token = $student->createToken('student-auth')->plainTextToken;

        $response = $this->withToken($token)->getJson('/api/student/profile');

        $response->assertOk()
            ->assertJsonPath('data.user.avatar_url', $expectedAvatarUrl);
    }

    public function test_student_can_update_profile_and_protected_attributes_remain_unchanged(): void
    {
        $this->travelTo('2026-12-09 12:00:00');
        $student = User::factory()->student('21020015')->create([
            'name' => 'Nguyễn Văn An',
            'email' => 'sv21020015@eduquiz.vn',
            'password' => 'Password123',
            'phone' => null,
            'date_of_birth' => null,
            'gender' => null,
        ]);
        $token = $student->createToken('student-auth')->plainTextToken;

        $response = $this->withToken($token)->putJson('/api/student/profile', [
            'name' => '  Trần Thị Bình  ',
            'phone' => '  +84 912-345-678  ',
            'date_of_birth' => '2004-08-15',
            'gender' => 'female',
            'email' => 'hijack@eduquiz.vn',
            'student_code' => 'HACKED999',
            'role' => 'admin',
            'status' => 'inactive',
            'password' => 'Hijacked123',
        ]);

        $response->assertOk()
            ->assertJsonPath('status', 'success')
            ->assertJsonPath('message', 'Cập nhật thông tin cá nhân thành công.')
            ->assertJsonPath('data.user.name', 'Trần Thị Bình')
            ->assertJsonPath('data.user.phone', '+84 912-345-678')
            ->assertJsonPath('data.user.date_of_birth', '2004-08-15')
            ->assertJsonPath('data.user.gender', 'female')
            ->assertJsonPath('data.user.email', 'sv21020015@eduquiz.vn')
            ->assertJsonPath('data.user.student_code', '21020015')
            ->assertJsonPath('data.user.role', 'student')
            ->assertJsonPath('data.user.status', 'active');

        $this->assertDatabaseHas('users', [
            'id' => $student->id,
            'name' => 'Trần Thị Bình',
            'phone' => '+84 912-345-678',
            'gender' => 'female',
            'email' => 'sv21020015@eduquiz.vn',
            'student_code' => '21020015',
            'role' => 'student',
            'status' => 'active',
        ]);
        $student->refresh();
        $this->assertSame('2004-08-15', $student->date_of_birth?->format('Y-m-d'));
        $this->assertTrue(Hash::check('Password123', $student->password));
    }

    public function test_student_can_clear_optional_profile_fields_with_blank_phone_and_null_values(): void
    {
        $student = User::factory()->student('21020015')->create([
            'name' => 'Nguyễn Văn An',
            'phone' => '0912345678',
            'date_of_birth' => '2004-08-15',
            'gender' => 'male',
        ]);
        $token = $student->createToken('student-auth')->plainTextToken;

        $response = $this->withToken($token)->putJson('/api/student/profile', [
            'name' => 'Nguyễn Văn An',
            'phone' => '   ',
            'date_of_birth' => null,
            'gender' => null,
        ]);

        $response->assertOk()
            ->assertJsonPath('data.user.phone', null)
            ->assertJsonPath('data.user.date_of_birth', null)
            ->assertJsonPath('data.user.gender', null);

        $this->assertDatabaseHas('users', [
            'id' => $student->id,
            'name' => 'Nguyễn Văn An',
            'phone' => null,
            'date_of_birth' => null,
            'gender' => null,
        ]);
    }

    public function test_student_can_update_date_of_birth_to_current_date(): void
    {
        $this->travelTo('2026-12-09 12:00:00');
        $student = User::factory()->student('21020015')->create();
        $token = $student->createToken('student-auth')->plainTextToken;

        $response = $this->withToken($token)->putJson('/api/student/profile', [
            'name' => 'Nguyễn Văn An',
            'date_of_birth' => '2026-12-09',
        ]);

        $response->assertOk()
            ->assertJsonPath('data.user.date_of_birth', '2026-12-09');
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    #[DataProvider('invalidProfileDataProvider')]
    public function test_returns_422_for_invalid_profile_update_payload(
        array $payload,
        string $errorField,
        string $errorMessage,
    ): void {
        $this->travelTo('2026-12-09 12:00:00');
        $student = User::factory()->student('21020015')->create([
            'name' => 'Original Name',
            'phone' => '0987654321',
            'date_of_birth' => '2004-05-10',
            'gender' => 'male',
        ]);
        $token = $student->createToken('student-auth')->plainTextToken;

        $response = $this->withToken($token)->putJson('/api/student/profile', $payload);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors([$errorField => $errorMessage]);

        $this->assertDatabaseHas('users', [
            'id' => $student->id,
            'name' => 'Original Name',
            'phone' => '0987654321',
            'gender' => 'male',
        ]);
        $this->assertSame('2004-05-10', $student->refresh()->date_of_birth?->format('Y-m-d'));
    }

    public function test_student_can_update_password_and_authenticate_with_new_password(): void
    {
        $student = User::factory()->student('21020015')->create([
            'email' => 'sv21020015@eduquiz.vn',
            'password' => 'OldPassword123',
        ]);
        $token = $student->createToken('student-auth')->plainTextToken;

        $response = $this->withToken($token)->putJson('/api/student/profile/password', [
            'current_password' => 'OldPassword123',
            'password' => 'NewPassword123',
            'password_confirmation' => 'NewPassword123',
        ]);

        $response->assertOk()
            ->assertJsonPath('status', 'success')
            ->assertJsonPath('message', 'Đổi mật khẩu thành công.');

        $student->refresh();
        $this->assertTrue(Hash::check('NewPassword123', $student->password));
        $this->assertFalse(Hash::check('OldPassword123', $student->password));

        $this->postJson('/api/auth/login', [
            'identifier' => 'sv21020015@eduquiz.vn',
            'password' => 'OldPassword123',
        ])->assertUnprocessable();

        $this->postJson('/api/auth/login', [
            'identifier' => 'sv21020015@eduquiz.vn',
            'password' => 'NewPassword123',
        ])->assertOk();
    }

    public function test_returns_422_when_password_change_required_fields_are_missing(): void
    {
        $student = User::factory()->student('21020015')->create([
            'password' => 'OldPassword123',
        ]);
        $token = $student->createToken('student-auth')->plainTextToken;

        $response = $this->withToken($token)->putJson('/api/student/profile/password', []);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors([
                'current_password' => 'Vui lòng nhập mật khẩu hiện tại.',
                'password' => 'Vui lòng nhập mật khẩu mới.',
            ]);
    }

    /**
     * @param  array<string, string>  $payload
     */
    #[DataProvider('invalidPasswordDataProvider')]
    public function test_returns_422_for_invalid_password_change_payload(
        array $payload,
        string $errorField,
        string $errorMessage,
    ): void {
        $student = User::factory()->student('21020015')->create([
            'password' => 'OldPassword123',
        ]);
        $token = $student->createToken('student-auth')->plainTextToken;

        $response = $this->withToken($token)->putJson('/api/student/profile/password', $payload);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors([$errorField => $errorMessage]);

        $this->assertTrue(Hash::check('OldPassword123', $student->refresh()->password));
    }

    #[DataProvider('supportedAvatarExtensionsProvider')]
    public function test_student_can_upload_supported_avatar_image(string $filename): void
    {
        Storage::fake('public');
        $student = User::factory()->student('21020015')->create([
            'avatar' => null,
        ]);
        $token = $student->createToken('student-auth')->plainTextToken;
        $file = UploadedFile::fake()->image($filename, 200, 200);

        $response = $this->withToken($token)->postJson('http://127.0.0.1:8001/api/student/profile/avatar', [
            'avatar' => $file,
        ]);

        $response->assertOk()
            ->assertJsonPath('status', 'success')
            ->assertJsonPath('message', 'Cập nhật ảnh đại diện thành công.');

        $storedPath = $response->json('data.user.avatar');
        $this->assertIsString($storedPath);
        $this->assertStringStartsWith('avatars/', $storedPath);
        $response->assertJsonPath('data.user.avatar_url', 'http://127.0.0.1:8001/storage/'.$storedPath);
        Storage::disk('public')->assertExists($storedPath);
        $this->assertDatabaseHas('users', [
            'id' => $student->id,
            'avatar' => $storedPath,
        ]);
    }

    public function test_uploading_new_avatar_deletes_previous_local_avatar_file(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('avatars/previous-avatar.png', 'old-avatar-content');
        $student = User::factory()->student('21020015')->create([
            'avatar' => 'avatars/previous-avatar.png',
        ]);
        $token = $student->createToken('student-auth')->plainTextToken;
        $file = UploadedFile::fake()->image('replacement.png', 200, 200);

        $response = $this->withToken($token)->postJson('/api/student/profile/avatar', [
            'avatar' => $file,
        ]);

        $response->assertOk();

        $newPath = $response->json('data.user.avatar');
        $this->assertIsString($newPath);
        Storage::disk('public')->assertMissing('avatars/previous-avatar.png');
        Storage::disk('public')->assertExists($newPath);
        $this->assertSame($newPath, $student->refresh()->avatar);
    }

    public function test_uploading_new_avatar_replaces_external_avatar_url_without_error(): void
    {
        Storage::fake('public');
        $student = User::factory()->student('21020015')->create([
            'avatar' => 'https://cdn.example.com/old-avatar.png',
        ]);
        $token = $student->createToken('student-auth')->plainTextToken;
        $file = UploadedFile::fake()->image('new-avatar.jpg', 200, 200);

        $response = $this->withToken($token)->postJson('http://127.0.0.1:8001/api/student/profile/avatar', [
            'avatar' => $file,
        ]);

        $response->assertOk();

        $newPath = $response->json('data.user.avatar');
        $this->assertIsString($newPath);
        $response->assertJsonPath('data.user.avatar_url', 'http://127.0.0.1:8001/storage/'.$newPath);
        Storage::disk('public')->assertExists($newPath);
        $this->assertSame($newPath, $student->refresh()->avatar);
    }

    public function test_returns_422_when_avatar_file_is_missing(): void
    {
        Storage::fake('public');
        $student = User::factory()->student('21020015')->create([
            'avatar' => 'avatars/keep-me.png',
        ]);
        $token = $student->createToken('student-auth')->plainTextToken;

        $response = $this->withToken($token)->postJson('/api/student/profile/avatar', []);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['avatar' => 'Vui lòng chọn ảnh đại diện.']);

        $this->assertSame([], Storage::disk('public')->allFiles('avatars'));
        $this->assertSame('avatars/keep-me.png', $student->refresh()->avatar);
    }

    public function test_returns_422_when_avatar_value_is_not_an_uploaded_file(): void
    {
        Storage::fake('public');
        $student = User::factory()->student('21020015')->create([
            'avatar' => 'avatars/keep-me.png',
        ]);
        $token = $student->createToken('student-auth')->plainTextToken;

        $response = $this->withToken($token)->postJson('/api/student/profile/avatar', [
            'avatar' => 'not-a-file',
        ]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['avatar' => 'Ảnh đại diện tải lên không hợp lệ.']);

        $this->assertSame([], Storage::disk('public')->allFiles('avatars'));
        $this->assertSame('avatars/keep-me.png', $student->refresh()->avatar);
    }

    public function test_returns_422_when_avatar_is_not_an_image(): void
    {
        Storage::fake('public');
        $student = User::factory()->student('21020015')->create([
            'avatar' => 'avatars/keep-me.png',
        ]);
        $token = $student->createToken('student-auth')->plainTextToken;
        $pdf = UploadedFile::fake()->create('document.pdf', 100, 'application/pdf');

        $response = $this->withToken($token)->postJson('/api/student/profile/avatar', [
            'avatar' => $pdf,
        ]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['avatar' => 'Tệp tải lên phải là hình ảnh.']);

        $this->assertSame([], Storage::disk('public')->allFiles('avatars'));
        $this->assertSame('avatars/keep-me.png', $student->refresh()->avatar);
    }

    public function test_returns_422_when_avatar_has_unsupported_image_format(): void
    {
        Storage::fake('public');
        $student = User::factory()->student('21020015')->create([
            'avatar' => 'avatars/keep-me.png',
        ]);
        $token = $student->createToken('student-auth')->plainTextToken;
        $gif = UploadedFile::fake()->image('animated.gif', 100, 100);

        $response = $this->withToken($token)->postJson('/api/student/profile/avatar', [
            'avatar' => $gif,
        ]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['avatar' => 'Ảnh đại diện chỉ chấp nhận định dạng JPG, PNG hoặc WEBP.']);

        $this->assertSame([], Storage::disk('public')->allFiles('avatars'));
        $this->assertSame('avatars/keep-me.png', $student->refresh()->avatar);
    }

    public function test_returns_422_when_avatar_exceeds_max_file_size(): void
    {
        Storage::fake('public');
        $student = User::factory()->student('21020015')->create([
            'avatar' => 'avatars/keep-me.png',
        ]);
        $token = $student->createToken('student-auth')->plainTextToken;
        $oversizedImage = UploadedFile::fake()->image('large.jpg', 100, 100)->size(2049);

        $response = $this->withToken($token)->postJson('/api/student/profile/avatar', [
            'avatar' => $oversizedImage,
        ]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['avatar' => 'Ảnh đại diện không được vượt quá 2MB.']);

        $this->assertSame([], Storage::disk('public')->allFiles('avatars'));
        $this->assertSame('avatars/keep-me.png', $student->refresh()->avatar);
    }
}
