<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\Exam;
use App\Models\User;

class ExamPolicy
{
    private function canManage(User $user): bool
    {
        return $user->status === UserStatus::Active
            && in_array($user->role, [UserRole::Admin, UserRole::Teacher], true);
    }

    public function viewAny(User $user): bool
    {
        return $this->canManage($user);
    }

    public function view(User $user, Exam $exam): bool
    {
        return $this->canManage($user);
    }

    public function create(User $user): bool
    {
        return $this->canManage($user);
    }

    public function update(User $user, Exam $exam): bool
    {
        return $this->canManage($user);
    }

    public function delete(User $user, Exam $exam): bool
    {
        return $this->canManage($user);
    }
}
