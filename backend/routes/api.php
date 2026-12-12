<?php

use App\Http\Controllers\Api\StudentAuthController;
use App\Http\Controllers\Api\StudentExamController;
use App\Http\Controllers\Api\StudentProfileController;
use App\Http\Controllers\Api\StudentQuestionController;
use App\Http\Controllers\Api\StudentResultController;
use Illuminate\Support\Facades\Route;

// Đảm bảo không viết sai chính tả đường dẫn: /test-connection
Route::get('/test-connection', function () {
    return response()->json([
        'status' => 'success',
        'message' => 'Tuyệt vời! React đã kết nối thành công với Laravel API.',
    ]);
});

Route::prefix('auth')->group(function (): void {
    Route::post('/register', [StudentAuthController::class, 'register'])
        ->name('auth.register');
    Route::post('/login', [StudentAuthController::class, 'login'])
        ->middleware('throttle:student-login')
        ->name('auth.login');

    Route::middleware('auth:sanctum')->group(function (): void {
        Route::get('/me', [StudentAuthController::class, 'me'])
            ->name('auth.me');
        Route::post('/logout', [StudentAuthController::class, 'logout'])
            ->name('auth.logout');
    });
});

Route::middleware(['auth:sanctum', 'student'])->group(function (): void {
    Route::prefix('student/profile')
        ->name('student.profile.')
        ->group(function (): void {
            Route::get('/', [StudentProfileController::class, 'show'])->name('show');
            Route::put('/', [StudentProfileController::class, 'update'])->name('update');
            Route::put('/password', [StudentProfileController::class, 'updatePassword'])->name('password');
            Route::post('/avatar', [StudentProfileController::class, 'updateAvatar'])->name('avatar');
        });

    Route::prefix('student/exams')
        ->name('student.exams.')
        ->group(function (): void {
            Route::get('/', [StudentExamController::class, 'index'])->name('index');
            Route::get('/{exam}', [StudentExamController::class, 'show'])
                ->whereNumber('exam')
                ->name('show');
            Route::post('/{exam}/start', [StudentExamController::class, 'start'])
                ->whereNumber('exam')
                ->name('start');
        });

    Route::prefix('student/results')
        ->name('student.results.')
        ->group(function (): void {
            Route::get('/', [StudentResultController::class, 'index'])->name('index');
            Route::get('/{result}', [StudentResultController::class, 'show'])
                ->whereNumber('result')
                ->name('show');
        });

    Route::post('/answers', [StudentQuestionController::class, 'saveAnswer'])
        ->name('student.answers.save');

    Route::post('/questions/bookmark', [StudentQuestionController::class, 'bookmark'])
        ->name('student.questions.bookmark');

    Route::prefix('exam-attempts')
        ->name('student.attempts.')
        ->group(function (): void {
            Route::get('/{attemptId}', [StudentExamController::class, 'take'])
                ->whereNumber('attemptId')
                ->name('take');
            Route::post('/{attemptId}/submit', [StudentExamController::class, 'submit'])
                ->whereNumber('attemptId')
                ->name('submit');
        });
});
