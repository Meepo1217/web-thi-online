<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\ExamResult;
use App\Models\User;

class ExamResultPolicy
{
    public function before(User $user, string $ability): ?bool
    {
        if ($user->status === UserStatus::Active && $user->role === UserRole::Admin) {
            return true;
        }

        return null;
    }

    public function viewAny(User $user): bool
    {
        return $user->status === UserStatus::Active
            && $user->role === UserRole::Teacher;
    }

    public function view(User $user, ExamResult $examResult): bool
    {
        if ($user->status !== UserStatus::Active) {
            return false;
        }

        if ($user->role === UserRole::Teacher) {
            $examResult->loadMissing(['session:id,created_by', 'exam:id,created_by']);

            return $examResult->session?->created_by === $user->id
                || $examResult->exam?->created_by === $user->id;
        }

        return $examResult->user_id === $user->id;
    }
}
