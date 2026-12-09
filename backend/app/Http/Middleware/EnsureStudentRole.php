<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureStudentRole
{
    /**
     * Allow the request only for authenticated, active student accounts.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user instanceof User || ! $user->isStudent() || ! $user->isActive()) {
            return response()->json([
                'status' => 'error',
                'message' => 'Tài khoản không có quyền truy cập cổng Sinh viên.',
            ], Response::HTTP_FORBIDDEN);
        }

        return $next($request);
    }
}
