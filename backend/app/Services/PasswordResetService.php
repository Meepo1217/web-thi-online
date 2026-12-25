<?php

namespace App\Services;

use App\Repositories\Contracts\PasswordResetTokenRepositoryInterface;
use App\Repositories\Contracts\UserRepositoryInterface;
use Carbon\Carbon;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class PasswordResetService extends BaseService
{
    public function __construct(
        private readonly PasswordResetTokenRepositoryInterface $tokens,
        private readonly UserRepositoryInterface $users,
    ) {}

    public function sendOtp(string $email): array
    {
        $email = Str::lower(trim($email));
        $user = $this->users->findByEmail($email);

        if ($user !== null) {
            $otp = (string) random_int(100000, 999999);
            $this->tokens->store($email, Hash::make($otp));

            Mail::raw("Mã OTP đặt lại mật khẩu của bạn là: {$otp}\nMã có hiệu lực trong 60 phút.", function ($message) use ($email): void {
                $message->to($email)->subject('Mã xác thực đặt lại mật khẩu');
            });

            if (app()->environment('local')) {
                Log::info('Password reset OTP generated', ['email' => $email, 'otp' => $otp]);
            }
        }

        return [
            'email' => $email,
            'status' => 'success',
            'message' => 'Nếu email tồn tại trong hệ thống, mã xác thực đã được gửi.',
        ];
    }

    public function verifyOtp(string $email, string $otp): array
    {
        $this->ensureValidOtp($email, $otp);

        return [
            'email' => Str::lower(trim($email)),
            'status' => 'success',
            'message' => 'Mã xác thực hợp lệ.',
        ];
    }

    public function resetPassword(string $email, string $otp, string $password): array
    {
        $this->ensureValidOtp($email, $otp);

        $email = Str::lower(trim($email));
        $user = $this->users->findByEmail($email);
        if ($user === null) {
            throw ValidationException::withMessages(['email' => ['Tài khoản không tồn tại.']]);
        }

        $this->users->updatePassword($user, $password);
        $this->tokens->delete($email);
        $user->tokens()->delete();

        return [
            'email' => $email,
            'status' => 'success',
            'message' => 'Đặt lại mật khẩu thành công.',
        ];
    }

    private function ensureValidOtp(string $email, string $otp): void
    {
        $email = Str::lower(trim($email));
        $record = $this->tokens->find($email);

        $createdAt = $record?->created_at ? Carbon::parse($record->created_at) : null;

        if ($record === null || $createdAt === null
            || $createdAt->isFuture()
            || now()->diffInMinutes($createdAt) >= 60
            || ! Hash::check($otp, $record->token)) {
            throw ValidationException::withMessages([
                'otp' => ['Mã xác thực không hợp lệ hoặc đã hết hạn.'],
            ]);
        }
    }
}
