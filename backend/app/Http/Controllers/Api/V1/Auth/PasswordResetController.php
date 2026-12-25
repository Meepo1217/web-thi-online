<?php

namespace App\Http\Controllers\Api\V1\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\PasswordResetForgotRequest;
use App\Http\Requests\Auth\PasswordResetRequest;
use App\Http\Requests\Auth\PasswordResetVerifyRequest;
use App\Http\Resources\Api\V1\Auth\PasswordResetResource;
use App\Services\PasswordResetService;
use Illuminate\Http\JsonResponse;

class PasswordResetController extends Controller
{
    public function __construct(private readonly PasswordResetService $service) {}

    public function forgot(PasswordResetForgotRequest $request): JsonResponse
    {
        $result = $this->service->sendOtp($request->string('email')->toString());

        return (new PasswordResetResource($result))->response()->setStatusCode(200);
    }

    public function verify(PasswordResetVerifyRequest $request): JsonResponse
    {
        $result = $this->service->verifyOtp(
            $request->string('email')->toString(),
            $request->string('otp')->toString(),
        );

        return (new PasswordResetResource($result))->response()->setStatusCode(200);
    }

    public function reset(PasswordResetRequest $request): JsonResponse
    {
        $result = $this->service->resetPassword(
            $request->string('email')->toString(),
            $request->string('otp')->toString(),
            $request->string('password')->toString(),
        );

        return (new PasswordResetResource($result))->response()->setStatusCode(200);
    }
}
