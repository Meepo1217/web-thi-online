<?php

namespace App\Services;

use App\Models\User;
use App\Repositories\Contracts\UserRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

class UserService extends BaseService
{
    private const KPI_CACHE_KEY = 'admin_users_kpi';

    private const ROLE_MAP = [
        'Thí sinh' => 'student',
        'Sinh viên' => 'student',
        'Giảng viên' => 'teacher',
        'Quản trị viên' => 'admin',
        'super-admin' => 'super-admin',
        'admin' => 'admin',
        'teacher' => 'teacher',
        'student' => 'student',
    ];

    public function __construct(
        private readonly UserRepositoryInterface $userRepository
    ) {}

    /**
     * Get paginated users and KPI statistics.
     *
     * @param  array{search?: ?string, role?: ?string, status?: ?string, sort?: ?string, per_page?: int|string}  $filters
     * @return array{paginator: LengthAwarePaginator, kpi: array{total: int, active: int, banned: int, pending: int}}
     */
    public function listUsers(array $filters): array
    {
        $perPage = (int) ($filters['per_page'] ?? 10);

        return [
            'paginator' => $this->userRepository->paginateWithFilters($filters, $perPage),
            'kpi' => Cache::store('file')->remember(
                self::KPI_CACHE_KEY,
                60,
                fn (): array => $this->userRepository->getKpiStats()
            ),
        ];
    }

    /**
     * Find a user by ID.
     */
    public function getUserById(int|string $id): User
    {
        /** @var User */
        return $this->userRepository->find($id);
    }

    /**
     * Create a new user.
     *
     * @param  array<string, mixed>  $data
     */
    public function createUser(array $data, ?UploadedFile $avatarFile = null): User
    {
        $payload = $this->normalizePayload($data, isCreate: true);

        if ($avatarFile !== null) {
            $payload['avatar'] = $avatarFile->store('avatars', 'public');
        }

        /** @var User */
        $user = $this->userRepository->create($payload);
        Cache::store('file')->forget(self::KPI_CACHE_KEY);

        return $user;
    }

    /**
     * Update an existing user.
     *
     * @param  array<string, mixed>  $data
     */
    public function updateUser(int|string $id, array $data, ?UploadedFile $avatarFile = null): User
    {
        $user = $this->getUserById($id);
        $payload = $this->normalizePayload($data, isCreate: false);

        if ($avatarFile !== null) {
            if (is_string($user->avatar) && $user->avatar !== '' && ! str_starts_with($user->avatar, 'http')) {
                Storage::disk('public')->delete($user->avatar);
            }
            $payload['avatar'] = $avatarFile->store('avatars', 'public');
        }

        /** @var User */
        $updated = $this->userRepository->update($id, $payload);
        Cache::store('file')->forget(self::KPI_CACHE_KEY);

        return $updated;
    }

    /**
     * Delete a user.
     */
    public function deleteUser(int|string $id): bool
    {
        $user = $this->getUserById($id);

        if (is_string($user->avatar) && $user->avatar !== '' && ! str_starts_with($user->avatar, 'http')) {
            Storage::disk('public')->delete($user->avatar);
        }

        $deleted = (bool) $this->userRepository->delete($id);
        Cache::store('file')->forget(self::KPI_CACHE_KEY);

        return $deleted;
    }

    /**
     * Toggle or set a user's account status.
     */
    public function toggleStatus(int|string $id, ?string $status = null): User
    {
        $user = $this->getUserById($id);
        $currentStatus = $user->status instanceof \BackedEnum ? $user->status->value : $user->status;
        $nextStatus = $status ?? ($currentStatus === 'banned' ? 'active' : 'banned');

        /** @var User */
        $updated = $this->userRepository->update($id, ['status' => $nextStatus]);
        Cache::store('file')->forget(self::KPI_CACHE_KEY);

        return $updated;
    }

    /**
     * Perform bulk action on multiple users.
     *
     * @param  array<int, int|string>  $ids
     */
    public function bulkAction(array $ids, string $action): int
    {
        $affected = match ($action) {
            'lock' => $this->userRepository->bulkUpdateStatus($ids, 'banned'),
            'unlock' => $this->userRepository->bulkUpdateStatus($ids, 'active'),
            'delete' => $this->userRepository->bulkDelete($ids),
            default => 0,
        };
        Cache::store('file')->forget(self::KPI_CACHE_KEY);

        return $affected;
    }

    /**
     * Normalize frontend/API payload fields to database columns.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function normalizePayload(array $data, bool $isCreate): array
    {
        $payload = [];

        $name = $data['name'] ?? $data['fullname'] ?? null;
        if ($name !== null) {
            $payload['name'] = $name;
        }

        if (array_key_exists('email', $data)) {
            $payload['email'] = $data['email'];
        }

        if (array_key_exists('phone', $data)) {
            $payload['phone'] = $data['phone'];
        }

        if (array_key_exists('student_code', $data)) {
            $payload['student_code'] = $data['student_code'];
        }

        if (array_key_exists('class_room', $data)) {
            $payload['class_room'] = $data['class_room'];
        } elseif (array_key_exists('classRoom', $data)) {
            $payload['class_room'] = $data['classRoom'];
        }

        if (array_key_exists('role', $data)) {
            $rawRole = (string) $data['role'];
            $payload['role'] = self::ROLE_MAP[$rawRole] ?? 'student';
        } elseif ($isCreate) {
            $payload['role'] = 'student';
        }

        if (array_key_exists('gender', $data)) {
            $payload['gender'] = $data['gender'];
        }

        if (array_key_exists('status', $data)) {
            $payload['status'] = $data['status'];
        } elseif ($isCreate) {
            $payload['status'] = 'active';
        }

        $password = $data['password'] ?? $data['newPassword'] ?? null;
        if (is_string($password) && $password !== '') {
            $payload['password'] = Hash::make($password);
        }

        return $payload;
    }
}
