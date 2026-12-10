<?php

namespace App\Services;

use App\Models\User;
use App\Repositories\Contracts\UserRepositoryInterface;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class StudentProfileService extends BaseService
{
    /**
     * Disk used to store public student avatars.
     */
    private const AVATAR_DISK = 'public';

    /**
     * Directory (inside the disk) where avatars are stored.
     */
    private const AVATAR_DIRECTORY = 'avatars';

    /**
     * Create a new student profile service instance.
     */
    public function __construct(
        private readonly UserRepositoryInterface $userRepository,
    ) {}

    /**
     * Update the editable personal information of a student.
     *
     * @param  array{name: string, phone?: string|null, date_of_birth?: string|null, gender?: string|null}  $data
     */
    public function updateProfile(User $user, array $data): User
    {
        return $this->userRepository->updateProfile($user, $data);
    }

    /**
     * Change the password of a student.
     */
    public function updatePassword(User $user, string $newPassword): User
    {
        return $this->userRepository->updatePassword($user, $newPassword);
    }

    /**
     * Store a new avatar image and remove the previously stored one.
     */
    public function updateAvatar(User $user, UploadedFile $avatar): User
    {
        $previousAvatar = $user->avatar;

        $storedPath = $avatar->store(self::AVATAR_DIRECTORY, self::AVATAR_DISK);

        $updatedUser = $this->userRepository->updateAvatar($user, $storedPath);

        $this->deleteStoredAvatar($previousAvatar, $storedPath);

        return $updatedUser;
    }

    /**
     * Delete an old avatar file when it lives on the local avatar disk.
     */
    private function deleteStoredAvatar(?string $avatarPath, string $currentPath): void
    {
        if (! is_string($avatarPath) || $avatarPath === '' || $avatarPath === $currentPath) {
            return;
        }

        if (Str::startsWith($avatarPath, ['http://', 'https://'])) {
            return;
        }

        Storage::disk(self::AVATAR_DISK)->delete($avatarPath);
    }
}
