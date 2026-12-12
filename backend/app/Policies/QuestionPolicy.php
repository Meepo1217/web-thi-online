<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\Question;
use App\Models\User;

class QuestionPolicy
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

    public function view(User $user, Question $question): bool
    {
        return $this->isActiveTeacher($user)
            && $question->created_by === $user->id;
    }

    public function create(User $user): bool
    {
        return $this->isActiveTeacher($user);
    }

    public function update(User $user, Question $question): bool
    {
        return $this->isActiveTeacher($user)
            && $question->created_by === $user->id;
    }

    public function delete(User $user, Question $question): bool
    {
        return $this->isActiveTeacher($user)
            && $question->created_by === $user->id;
    }
}
