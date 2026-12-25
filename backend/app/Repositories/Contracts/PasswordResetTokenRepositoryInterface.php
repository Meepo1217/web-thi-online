<?php

namespace App\Repositories\Contracts;

interface PasswordResetTokenRepositoryInterface
{
    public function store(string $email, string $hashedOtp): void;

    public function find(string $email): ?object;

    public function delete(string $email): void;
}
