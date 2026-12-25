<?php

namespace App\Repositories\Eloquent;

use App\Models\User;
use App\Repositories\Contracts\UserRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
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

    public function findByEmail(string $email): ?User
    {
        /** @var User|null $user */
        $user = $this->model->newQuery()
            ->whereRaw('LOWER(email) = ?', [Str::lower(trim($email))])
            ->first();

        return $user;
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
     * @param  array{name: string, email: string, password: string, student_code?: string|null}  $data
     */
    public function createStudent(array $data): User
    {
        $studentCode = isset($data['student_code']) && trim((string) $data['student_code']) !== ''
            ? Str::upper(trim((string) $data['student_code']))
            : null;

        /** @var User $user */
        $user = $this->model->newQuery()->create([
            'name' => trim($data['name']),
            'email' => Str::lower(trim($data['email'])),
            'student_code' => $studentCode,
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

    /**
     * @param  array{search?: ?string, role?: ?string, status?: ?string, sort?: ?string}  $filters
     */
    public function paginateWithFilters(array $filters, int $perPage = 10): LengthAwarePaginator
    {
        $query = $this->model->newQuery()->select([
            'id',
            'name',
            'email',
            'role',
            'student_code',
            'phone',
            'class_room',
            'avatar',
            'gender',
            'status',
            'email_verified_at',
            'created_at',
            'updated_at',
        ]);

        $search = trim((string) ($filters['search'] ?? ''));
        if ($search !== '') {
            $pattern = '%'.mb_strtolower($search, 'UTF-8').'%';
            $query->where(function (Builder $builder) use ($pattern): void {
                $builder->whereRaw('LOWER(name) LIKE ?', [$pattern])
                    ->orWhereRaw('LOWER(email) LIKE ?', [$pattern])
                    ->orWhereRaw('LOWER(COALESCE(student_code, \'\')) LIKE ?', [$pattern]);
            });
        }

        $role = (string) ($filters['role'] ?? 'all');
        if ($role !== '' && $role !== 'all') {
            if ($role === 'admin') {
                $query->whereIn('role', ['admin', 'super-admin']);
            } else {
                $query->where('role', $role);
            }
        }

        $status = (string) ($filters['status'] ?? 'all');
        if ($status !== '' && $status !== 'all') {
            $query->where('status', $status);
        }

        $sort = (string) ($filters['sort'] ?? 'latest');
        match ($sort) {
            'oldest' => $query->orderBy('created_at')->orderBy('id'),
            'name' => $query->orderBy('name')->orderBy('id'),
            default => $query->orderByDesc('created_at')->orderByDesc('id'),
        };

        return $query->paginate(max(1, min($perPage, 100)));
    }

    /**
     * @return array{total: int, active: int, banned: int, pending: int}
     */
    public function getKpiStats(): array
    {
        $row = $this->model->newQuery()
            ->selectRaw('COUNT(*) as total')
            ->selectRaw("SUM(CASE WHEN status = 'active' THEN 1 ELSE 0 END) as active")
            ->selectRaw("SUM(CASE WHEN status = 'banned' THEN 1 ELSE 0 END) as banned")
            ->selectRaw("SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending")
            ->first();

        return [
            'total' => (int) ($row?->total ?? 0),
            'active' => (int) ($row?->active ?? 0),
            'banned' => (int) ($row?->banned ?? 0),
            'pending' => (int) ($row?->pending ?? 0),
        ];
    }

    /**
     * @param  array<int, int|string>  $ids
     */
    public function bulkUpdateStatus(array $ids, string $status): int
    {
        return $this->model->newQuery()
            ->whereIn('id', $ids)
            ->update(['status' => $status]);
    }

    /**
     * @param  array<int, int|string>  $ids
     */
    public function bulkDelete(array $ids): int
    {
        return $this->model->newQuery()
            ->whereIn('id', $ids)
            ->delete();
    }
}
