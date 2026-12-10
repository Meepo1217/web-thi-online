<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\Question;
use App\Models\User;

class QuestionPolicy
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

    public function view(User $user, Question $question): bool
    {
        return $this->canManage($user);
    }

    public function create(User $user): bool
    {
        return $this->canManage($user);
    }

    public function update(User $user, Question $question): bool
    {
        return $this->canManage($user);
    }

    public function delete(User $user, Question $question): bool
    {
        return $this->canManage($user);
    }
}
