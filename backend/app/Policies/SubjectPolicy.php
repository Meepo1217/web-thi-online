<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\Subject;
use App\Models\User;

class SubjectPolicy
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

    public function view(User $user, Subject $subject): bool
    {
        return $this->canManage($user);
    }

    public function create(User $user): bool
    {
        return $this->canManage($user);
    }

    public function update(User $user, Subject $subject): bool
    {
        return $this->canManage($user);
    }

    public function delete(User $user, Subject $subject): bool
    {
        return $this->canManage($user);
    }
}
