<?php

namespace App\Repositories\Eloquent;

use App\Models\User;
use App\Repositories\Contracts\UserRepositoryInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;

class UserRepository extends BaseRepository implements UserRepositoryInterface
{
    /**
     * Create a new user repository instance.
     */
    public function __construct(User $model)
    {
        parent::__construct($model);
    }

    /**
     * Find a user by email (case-insensitive) or student code.
     */
    public function findByEmailOrStudentCode(string $identifier): ?User
    {
        $normalized = Str::lower(trim($identifier));

        if ($normalized === '') {
            return null;
        }

        /** @var User|null $user */
        $user = $this->model->newQuery()
            ->where(function (Builder $query) use ($normalized): void {
                $query->whereRaw('LOWER(email) = ?', [$normalized])
                    ->orWhereRaw('LOWER(student_code) = ?', [$normalized]);
            })
            ->first();

        return $user;
    }

    /**
     * Create a new active student user account.
     *
     * @param  array{name: string, email: string, student_code: string, password: string}  $data
     */
    public function createStudent(array $data): User
    {
        /** @var User $user */
        $user = $this->model->newQuery()->create([
            'name' => trim($data['name']),
            'email' => Str::lower(trim($data['email'])),
            'student_code' => Str::upper(trim($data['student_code'])),
            'password' => $data['password'],
            'role' => 'student',
            'status' => 'active',
        ]);

        return $user;
    }

    /**
     * Update the editable personal profile fields of a user.
     *
     * @param  array{name: string, phone?: string|null, date_of_birth?: string|null, gender?: string|null}  $data
     */
    public function updateProfile(User $user, array $data): User
    {
        $user->fill([
            'name' => $data['name'],
            'phone' => $data['phone'] ?? null,
            'date_of_birth' => $data['date_of_birth'] ?? null,
            'gender' => $data['gender'] ?? null,
        ])->save();

        return $user->refresh();
    }

    /**
     * Replace the password of a user (hashed by the model cast).
     */
    public function updatePassword(User $user, string $password): User
    {
        $user->forceFill(['password' => $password])->save();

        return $user;
    }

    /**
     * Store the relative avatar path of a user.
     */
    public function updateAvatar(User $user, string $avatarPath): User
    {
        $user->forceFill(['avatar' => $avatarPath])->save();

        return $user->refresh();
    }
}
