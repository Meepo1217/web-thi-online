<?php

namespace Tests\Unit\Admin\Services;

use App\Enums\UserStatus;
use App\Models\User;
use App\Repositories\Contracts\UserRepositoryInterface;
use App\Services\UserService;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Mockery;
use Tests\TestCase;

class UserServiceTest extends TestCase
{
    public function test_create_user_normalizes_frontend_fields_and_hashes_password(): void
    {
        $repository = Mockery::mock(UserRepositoryInterface::class);
        $repository->shouldReceive('create')
            ->once()
            ->with(Mockery::on(function (array $payload): bool {
                return $payload['name'] === 'Nguyễn Minh An'
                    && $payload['email'] === 'minhan@example.test'
                    && $payload['class_room'] === '68PM3'
                    && $payload['role'] === 'student'
                    && $payload['status'] === 'active'
                    && Hash::check('secret123', $payload['password']);
            }))
            ->andReturn(new User);

        $result = (new UserService($repository))->createUser([
            'fullname' => 'Nguyễn Minh An',
            'email' => 'minhan@example.test',
            'classRoom' => '68PM3',
            'role' => 'Thí sinh',
            'password' => 'secret123',
        ]);

        $this->assertInstanceOf(User::class, $result);
    }

    public function test_create_user_falls_back_to_student_for_an_unknown_role(): void
    {
        $repository = Mockery::mock(UserRepositoryInterface::class);
        $repository->shouldReceive('create')
            ->once()
            ->with(Mockery::on(fn (array $payload): bool => $payload['role'] === 'student'))
            ->andReturn(new User);

        (new UserService($repository))->createUser([
            'name' => 'Nguyễn Minh An',
            'email' => 'minhan@example.test',
            'role' => 'unknown',
            'password' => 'secret123',
        ]);

        $this->addToAssertionCount(1);
    }

    public function test_update_user_hashes_a_new_password_and_keeps_other_fields(): void
    {
        $user = new User;
        $user->forceFill(['id' => 10, 'avatar' => 'https://example.test/avatar.png']);

        $repository = Mockery::mock(UserRepositoryInterface::class);
        $repository->shouldReceive('find')->once()->with(10)->andReturn($user);
        $repository->shouldReceive('update')
            ->once()
            ->with(10, Mockery::on(function (array $payload): bool {
                return $payload['name'] === 'Tên mới'
                    && Hash::check('newpass123', $payload['password']);
            }))
            ->andReturn($user);

        $result = (new UserService($repository))->updateUser(10, [
            'name' => 'Tên mới',
            'newPassword' => 'newpass123',
        ]);

        $this->assertSame($user, $result);
    }

    public function test_toggle_status_switches_between_banned_and_active(): void
    {
        $activeUser = new User;
        $activeUser->forceFill(['id' => 10, 'status' => 'active']);
        $bannedUser = new User;
        $bannedUser->forceFill(['id' => 10, 'status' => 'banned']);

        $repository = Mockery::mock(UserRepositoryInterface::class);
        $repository->shouldReceive('find')->twice()->with(10)->andReturn($activeUser, $bannedUser);
        $repository->shouldReceive('update')->once()->with(10, ['status' => 'banned'])->andReturn($bannedUser);
        $repository->shouldReceive('update')->once()->with(10, ['status' => 'active'])->andReturn($activeUser);

        $service = new UserService($repository);

        $this->assertSame(UserStatus::Banned, $service->toggleStatus(10)->status);
        $this->assertSame(UserStatus::Active, $service->toggleStatus(10)->status);
    }

    public function test_delete_user_removes_a_local_avatar_without_deleting_an_external_avatar(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('avatars/profile.png', 'avatar');

        $localUser = new User;
        $localUser->forceFill(['id' => 10, 'avatar' => 'avatars/profile.png']);
        $externalUser = new User;
        $externalUser->forceFill(['id' => 11, 'avatar' => 'https://example.test/avatar.png']);

        $repository = Mockery::mock(UserRepositoryInterface::class);
        $repository->shouldReceive('find')->once()->with(10)->andReturn($localUser);
        $repository->shouldReceive('delete')->once()->with(10)->andReturn(true);
        $repository->shouldReceive('find')->once()->with(11)->andReturn($externalUser);
        $repository->shouldReceive('delete')->once()->with(11)->andReturn(true);

        $service = new UserService($repository);

        $this->assertTrue($service->deleteUser(10));
        $this->assertFalse(Storage::disk('public')->exists('avatars/profile.png'));
        $this->assertTrue($service->deleteUser(11));
    }

    public function test_bulk_actions_delegate_to_the_matching_repository_operation(): void
    {
        $repository = Mockery::mock(UserRepositoryInterface::class);
        $repository->shouldReceive('bulkUpdateStatus')->once()->with([1, 2], 'banned')->andReturn(2);
        $repository->shouldReceive('bulkUpdateStatus')->once()->with([1, 2], 'active')->andReturn(2);
        $repository->shouldReceive('bulkDelete')->once()->with([1, 2])->andReturn(2);

        $service = new UserService($repository);

        $this->assertSame(2, $service->bulkAction([1, 2], 'lock'));
        $this->assertSame(2, $service->bulkAction([1, 2], 'unlock'));
        $this->assertSame(2, $service->bulkAction([1, 2], 'delete'));
    }
}
