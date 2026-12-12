<?php

namespace App\Services;

use App\Enums\UserRole;
use App\Models\User;

abstract class BaseService
{
    protected function isAdmin(User $actor): bool
    {
        return $actor->role === UserRole::Admin;
    }
}
