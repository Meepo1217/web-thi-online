<?php

namespace Tests\Unit\Student\Services;

use App\Models\User;
use App\Repositories\Contracts\UserRepositoryInterface;
use App\Services\StudentProfileService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Mockery;
use Tests\TestCase;

class StudentProfileServiceTest extends TestCase
{
    public function test_delegates_profile_update_to_user_repository(): void
    {
        $user = new User(['name' => 'Old Name']);
        $updatedUser = new User(['name' => 'New Name', 'phone' => '0912345678']);
        $payload = ['name' => 'New Name', 'phone' => '0912345678'];

        $repository = $this->mock(UserRepositoryInterface::class);
        $repository->shouldReceive('updateProfile')
            ->once()
            ->with($user, $payload)
            ->andReturn($updatedUser);

        $service = new StudentProfileService($repository);

        $result = $service->updateProfile($user, $payload);

        $this->assertSame($updatedUser, $result);
    }

    public function test_delegates_password_update_to_user_repository(): void
    {
        $user = new User(['name' => 'Sinh Viên A']);

        $repository = $this->mock(UserRepositoryInterface::class);
        $repository->shouldReceive('updatePassword')
            ->once()
            ->with($user, 'NewPassword123')
            ->andReturn($user);

        $service = new StudentProfileService($repository);

        $result = $service->updatePassword($user, 'NewPassword123');

        $this->assertSame($user, $result);
    }

    public function test_stores_new_avatar_updates_repository_and_deletes_old_local_avatar(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('avatars/old-avatar.jpg', 'old-image-content');

        $user = new User([
            'name' => 'Sinh Viên A',
            'avatar' => 'avatars/old-avatar.jpg',
        ]);
        $updatedUser = new User(['name' => 'Sinh Viên A']);
        $uploadedFile = UploadedFile::fake()->image('new-avatar.png');

        $storedPath = null;
        $repository = $this->mock(UserRepositoryInterface::class);
        $repository->shouldReceive('updateAvatar')
            ->once()
            ->with(
                $user,
                Mockery::on(function (mixed $path) use (&$storedPath): bool {
                    if (! is_string($path) || ! str_starts_with($path, 'avatars/')) {
                        return false;
                    }

                    $storedPath = $path;

                    return true;
                }),
            )
            ->andReturn($updatedUser);

        $service = new StudentProfileService($repository);

        $result = $service->updateAvatar($user, $uploadedFile);

        $this->assertSame($updatedUser, $result);
        $this->assertIsString($storedPath);
        Storage::disk('public')->assertExists($storedPath);
        Storage::disk('public')->assertMissing('avatars/old-avatar.jpg');
    }

    public function test_does_not_attempt_local_delete_when_previous_avatar_is_external_url(): void
    {
        Storage::fake('public');

        $user = new User([
            'name' => 'Sinh Viên A',
            'avatar' => 'https://cdn.example.com/avatar.png',
        ]);
        $uploadedFile = UploadedFile::fake()->image('avatar.jpg');

        $storedPath = null;
        $repository = $this->mock(UserRepositoryInterface::class);
        $repository->shouldReceive('updateAvatar')
            ->once()
            ->with(
                $user,
                Mockery::on(function (mixed $path) use (&$storedPath): bool {
                    if (! is_string($path)) {
                        return false;
                    }

                    $storedPath = $path;

                    return str_starts_with($path, 'avatars/');
                }),
            )
            ->andReturn($user);

        $service = new StudentProfileService($repository);

        $result = $service->updateAvatar($user, $uploadedFile);

        $this->assertSame($user, $result);
        $this->assertIsString($storedPath);
        Storage::disk('public')->assertExists($storedPath);
    }
}
