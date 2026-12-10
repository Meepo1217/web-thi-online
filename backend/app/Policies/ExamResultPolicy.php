<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\ExamResult;
use App\Models\User;

class ExamResultPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->status === UserStatus::Active
            && in_array($user->role, [UserRole::Admin, UserRole::Teacher], true);
    }

    public function view(User $user, ExamResult $examResult): bool
    {
        if ($user->status !== UserStatus::Active) {
            return false;
        }

        if (in_array($user->role, [UserRole::Admin, UserRole::Teacher], true)) {
            return true;
        }

        return $examResult->user_id === $user->id;
    }
}
