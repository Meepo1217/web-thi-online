<?php

namespace Tests\Feature\Admin;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class UserManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_can_list_filter_sort_and_paginate_users_with_kpi(): void
    {
        User::factory()->create([
            'name' => 'Nguyễn Hoàng Nam',
            'email' => 'nam@huce.edu.vn',
            'role' => 'super-admin',
            'status' => 'active',
        ]);
        User::factory()->create([
            'name' => 'Đặng Mai Anh',
            'email' => 'maianh@student.huce.edu.vn',
            'role' => 'student',
            'status' => 'active',
        ]);
        User::factory()->create([
            'name' => 'Vũ Minh Khoa',
            'email' => 'khoa@huce.edu.vn',
            'role' => 'teacher',
            'status' => 'pending',
        ]);
        User::factory()->create([
            'name' => 'Lê Quốc Bảo',
            'email' => 'bao@student.huce.edu.vn',
            'role' => 'student',
            'status' => 'banned',
        ]);

        $response = $this->getJson('/api/admin/users?search=maianh&role=student&status=active&per_page=10');

        $response->assertOk()
            ->assertHeader('content-type', 'application/json')
            ->assertJsonPath('status', 'success')
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.name', 'Đặng Mai Anh')
            ->assertJsonPath('kpi.total', 4)
            ->assertJsonPath('kpi.active', 2)
            ->assertJsonPath('kpi.banned', 1)
            ->assertJsonPath('kpi.pending', 1)
            ->assertJsonStructure([
                'status',
                'data' => [
                    '*' => [
                        'id',
                        'name',
                        'email',
                        'role',
                        'status',
                        'avatar_url',
                        'created_at',
                    ],
                ],
                'meta' => ['current_page', 'last_page', 'per_page', 'total'],
                'kpi' => ['total', 'active', 'banned', 'pending'],
            ]);
    }

    public function test_can_create_user_with_frontend_fields_and_hashed_password(): void
    {
        $response = $this->postJson('/api/admin/users', [
            'name' => 'Trần Minh Tuấn',
            'email' => 'tuan.tm@student.huce.edu.vn',
            'phone' => '0912345678',
            'classRoom' => '68PM3',
            'role' => 'Thí sinh',
            'gender' => 'Nam',
            'password' => 'secret123',
            'confirmPassword' => 'secret123',
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.name', 'Trần Minh Tuấn')
            ->assertJsonPath('data.class_room', '68PM3')
            ->assertJsonPath('data.role', 'student')
            ->assertJsonPath('data.status', 'active');

        $user = User::where('email', 'tuan.tm@student.huce.edu.vn')->firstOrFail();
        $this->assertTrue(Hash::check('secret123', $user->password));
    }

    public function test_create_user_returns_422_for_invalid_email_and_unconfirmed_password(): void
    {
        $this->postJson('/api/admin/users', [
            'name' => 'Nguyễn Minh An',
            'email' => 'not-an-email',
            'role' => 'student',
            'password' => 'secret123',
            'confirmPassword' => 'different123',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['email', 'password'])
            ->assertJsonPath('errors.email.0', 'Địa chỉ Email không hợp lệ.')
            ->assertJsonPath('errors.password.0', 'Mật khẩu và xác nhận mật khẩu không khớp.');

        $this->assertDatabaseCount('users', 0);
    }

    public function test_create_user_returns_422_for_duplicate_unique_fields_and_invalid_values(): void
    {
        User::factory()->create([
            'email' => 'existing@example.test',
            'student_code' => 'SV-001',
        ]);

        $this->postJson('/api/admin/users', [
            'name' => 'Nguyễn Minh An',
            'email' => 'existing@example.test',
            'student_code' => 'SV-001',
            'role' => 'invalid-role',
            'status' => 'invalid-status',
            'gender' => 'invalid-gender',
            'password' => 'short',
            'password_confirmation' => 'different',
            'avatar' => UploadedFile::fake()->create('avatar.txt', 10, 'text/plain'),
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors([
                'email',
                'student_code',
                'role',
                'status',
                'gender',
                'password',
                'avatar',
            ]);

        $this->assertDatabaseCount('users', 1);
    }

    public function test_can_show_update_toggle_status_and_delete_user(): void
    {
        $user = User::factory()->create([
            'name' => 'Bùi Quang Huy',
            'role' => 'student',
            'status' => 'active',
        ]);

        $this->getJson("/api/admin/users/{$user->id}")
            ->assertOk()
            ->assertJsonPath('data.name', 'Bùi Quang Huy');

        $this->putJson("/api/admin/users/{$user->id}", [
            'name' => 'Bùi Quang Huy Updated',
            'phone' => '0354928675',
            'classRoom' => '68PM3',
            'role' => 'Giảng viên',
            'gender' => 'Nam',
            'newPassword' => 'newpass123',
            'confirmPassword' => 'newpass123',
        ])
            ->assertOk()
            ->assertJsonPath('data.name', 'Bùi Quang Huy Updated')
            ->assertJsonPath('data.role', 'teacher')
            ->assertJsonPath('data.class_room', '68PM3');

        $user->refresh();
        $this->assertTrue(Hash::check('newpass123', $user->password));

        $this->patchJson("/api/admin/users/{$user->id}/status")
            ->assertOk()
            ->assertJsonPath('data.status', 'banned');

        $this->deleteJson("/api/admin/users/{$user->id}")
            ->assertOk();

        $this->assertDatabaseMissing('users', ['id' => $user->id]);
    }

    public function test_missing_user_endpoints_return_404(): void
    {
        $this->getJson('/api/admin/users/999999')
            ->assertNotFound();

        $this->putJson('/api/admin/users/999999', ['name' => 'Không tồn tại'])
            ->assertNotFound();

        $this->patchJson('/api/admin/users/999999/status', ['status' => 'banned'])
            ->assertNotFound();

        $this->deleteJson('/api/admin/users/999999')
            ->assertNotFound();
    }

    public function test_can_perform_bulk_actions(): void
    {
        $users = User::factory()->count(2)->create(['status' => 'active']);
        $ids = $users->pluck('id')->all();

        $this->postJson('/api/admin/users/bulk', [
            'ids' => $ids,
            'action' => 'lock',
        ])
            ->assertOk()
            ->assertJsonPath('affected', 2);

        $this->assertSame(2, User::whereIn('id', $ids)->where('status', 'banned')->count());

        $this->postJson('/api/admin/users/bulk', [
            'ids' => $ids,
            'action' => 'delete',
        ])
            ->assertOk()
            ->assertJsonPath('affected', 2);

        $this->assertSame(0, User::whereIn('id', $ids)->count());
    }

    public function test_user_filter_status_and_bulk_validation_return_422(): void
    {
        $this->getJson('/api/admin/users?role=invalid&status=invalid&per_page=101')
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['role', 'status', 'per_page']);

        $this->patchJson('/api/admin/users/999999/status', ['status' => 'invalid'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['status']);

        $this->postJson('/api/admin/users/bulk', [
            'ids' => [],
            'action' => 'invalid',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['ids', 'action']);
    }
}
