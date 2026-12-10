<?php

namespace App\Repositories\Contracts;

use App\Models\User;

interface UserRepositoryInterface extends BaseRepositoryInterface
{
    /**
     * Find a user by email (case-insensitive) or student code.
     */
    public function findByEmailOrStudentCode(string $identifier): ?User;

    /**
     * Create a new active student user account.
     *
     * @param  array{name: string, email: string, student_code: string, password: string}  $data
     */
    public function createStudent(array $data): User;

    /**
     * Update the editable personal profile fields of a user.
     *
     * @param  array{name: string, phone?: string|null, date_of_birth?: string|null, gender?: string|null}  $data
     */
    public function updateProfile(User $user, array $data): User;

    /**
     * Replace the password of a user (hashed by the model cast).
     */
    public function updatePassword(User $user, string $password): User;

    /**
     * Store the relative avatar path of a user.
     */
    public function updateAvatar(User $user, string $avatarPath): User;
}
