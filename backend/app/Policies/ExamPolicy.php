<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\Exam;
use App\Models\User;

class ExamPolicy
{
    public function before(User $user, string $ability): ?bool
    {
        if ($user->status === UserStatus::Active && $user->role === UserRole::Admin) {
            return true;
        }

        return null;
    }

    private function isActiveTeacher(User $user): bool
    {
        return $user->status === UserStatus::Active
            && $user->role === UserRole::Teacher;
    }

    public function viewAny(User $user): bool
    {
        return $this->isActiveTeacher($user);
    }

    public function view(User $user, Exam $exam): bool
    {
        return $this->isActiveTeacher($user)
            && $exam->created_by === $user->id;
    }

    public function create(User $user): bool
    {
        return $this->isActiveTeacher($user);
    }

    public function update(User $user, Exam $exam): bool
    {
        return $this->isActiveTeacher($user)
            && $exam->created_by === $user->id;
    }

    public function delete(User $user, Exam $exam): bool
    {
        return $this->isActiveTeacher($user)
            && $exam->created_by === $user->id;
    }
}
