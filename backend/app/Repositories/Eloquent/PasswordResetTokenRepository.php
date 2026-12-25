<?php

namespace App\Repositories\Eloquent;

use App\Repositories\Contracts\PasswordResetTokenRepositoryInterface;
use Illuminate\Support\Facades\DB;

class PasswordResetTokenRepository implements PasswordResetTokenRepositoryInterface
{
    public function store(string $email, string $hashedOtp): void
    {
        DB::table('password_reset_tokens')->updateOrInsert(
            ['email' => $email],
            ['token' => $hashedOtp, 'created_at' => now()],
        );
    }

    public function find(string $email): ?object
    {
        $record = DB::table('password_reset_tokens')->where('email', $email)->first();

        return $record ?: null;
    }

    public function delete(string $email): void
    {
        DB::table('password_reset_tokens')->where('email', $email)->delete();
    }
}
