<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\ExamSession;
use App\Models\User;

class ExamSessionPolicy
{
    public function before(User $user, string $ability): ?bool
    {
        if ($user->role === UserRole::Admin && $user->status === UserStatus::Active) {
            return true;
        }

        return null;
    }

    private function isActiveTeacher(User $user): bool
    {
        return $user->role === UserRole::Teacher && $user->status === UserStatus::Active;
    }

    private function ownsSession(User $user, ExamSession $examSession): bool
    {
        if ($examSession->created_by === $user->id) {
            return true;
        }

        return $examSession->exam()->where('created_by', $user->id)->exists();
    }

    public function viewAny(User $user): bool
    {
        return $this->isActiveTeacher($user);
    }

    public function view(User $user, ExamSession $examSession): bool
    {
        return $this->isActiveTeacher($user) && $this->ownsSession($user, $examSession);
    }

    public function create(User $user): bool
    {
        return $this->isActiveTeacher($user);
    }

    public function update(User $user, ExamSession $examSession): bool
    {
        return $this->isActiveTeacher($user) && $this->ownsSession($user, $examSession);
    }

    public function delete(User $user, ExamSession $examSession): bool
    {
        return $this->isActiveTeacher($user) && $this->ownsSession($user, $examSession);
    }

    public function monitor(User $user, ExamSession $examSession): bool
    {
        return $this->view($user, $examSession);
    }
}
