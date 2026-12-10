<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\User;

class StudentPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->status === UserStatus::Active
            && in_array($user->role, [UserRole::Admin, UserRole::Teacher], true);
    }

    public function view(User $user, User $student): bool
    {
        return $this->viewAny($user) && $student->role === UserRole::Student;
    }
}
