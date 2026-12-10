<?php

namespace App\Services;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\ModelNotFoundException;

class StudentService extends BaseService
{
    /**
     * @param  array<string, mixed>  $filters
     */
    public function paginate(array $filters = []): LengthAwarePaginator
    {
        $perPage = min(max((int) ($filters['per_page'] ?? 15), 1), 100);
        $search = trim((string) ($filters['search'] ?? ''));
        $status = trim((string) ($filters['status'] ?? ''));

        return User::query()
            ->where('role', UserRole::Student->value)
            ->withCount('examResults')
            ->withAvg('examResults', 'score')
            ->when($status !== '', function ($query) use ($status): void {
                $query->where('status', $status);
            })
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($subQuery) use ($search): void {
                    $subQuery->whereLike('name', "%{$search}%")
                        ->orWhereLike('email', "%{$search}%")
                        ->orWhereLike('student_code', "%{$search}%");
                });
            })
            ->latest('id')
            ->paginate($perPage);
    }

    public function getDetail(User $student): User
    {
        if ($student->role !== UserRole::Student) {
            throw new ModelNotFoundException('Không tìm thấy sinh viên.');
        }

        return $student
            ->loadCount('examResults')
            ->loadAvg('examResults', 'score')
            ->load([
                'examResults' => function ($query): void {
                    $query->with(['exam:id,code,title', 'session:id,title,room'])
                        ->withCount('violations')
                        ->latest('id')
                        ->limit(10);
                },
            ]);
    }
}
