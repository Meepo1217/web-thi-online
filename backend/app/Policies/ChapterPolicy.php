<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\Chapter;
use App\Models\User;

class ChapterPolicy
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

    public function view(User $user, Chapter $chapter): bool
    {
        return $this->canManage($user);
    }

    public function create(User $user): bool
    {
        return $this->canManage($user);
    }

    public function update(User $user, Chapter $chapter): bool
    {
        return $this->canManage($user);
    }

    public function delete(User $user, Chapter $chapter): bool
    {
        return $this->canManage($user);
    }
}
