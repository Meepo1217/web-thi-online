<?php

use App\Http\Controllers\Api\NotificationController;
use App\Http\Controllers\Api\SubjectController;
use App\Http\Controllers\Api\UserController;
use Illuminate\Support\Facades\Route;

// Đảm bảo không viết sai chính tả đường dẫn: /test-connection
Route::get('/test-connection', function () {
    return response()->json([
        'status' => 'success',
        'message' => 'Tuyệt vời! React đã kết nối thành công với Laravel API.',
    ]);
});

Route::prefix('admin')->group(function (): void {
    Route::get('/users', [UserController::class, 'index'])->name('admin.users.index');
    Route::post('/users', [UserController::class, 'store'])->name('admin.users.store');
    Route::post('/users/bulk', [UserController::class, 'bulkAction'])->name('admin.users.bulk');
    Route::get('/users/{id}', [UserController::class, 'show'])->name('admin.users.show');
    Route::match(['put', 'patch'], '/users/{id}', [UserController::class, 'update'])->name('admin.users.update');
    Route::patch('/users/{id}/status', [UserController::class, 'toggleStatus'])->name('admin.users.toggle-status');
    Route::delete('/users/{id}', [UserController::class, 'destroy'])->name('admin.users.destroy');

    Route::get('/notifications', [NotificationController::class, 'index'])->name('admin.notifications.index');
    Route::post('/notifications', [NotificationController::class, 'store'])->name('admin.notifications.store');
    Route::post('/notifications/bulk', [NotificationController::class, 'bulkAction'])->name('admin.notifications.bulk');
    Route::get('/notifications/{id}', [NotificationController::class, 'show'])->name('admin.notifications.show');
    Route::match(['put', 'patch'], '/notifications/{id}', [NotificationController::class, 'update'])->name('admin.notifications.update');
    Route::patch('/notifications/{id}/status', [NotificationController::class, 'toggleStatus'])->name('admin.notifications.toggle-status');
    Route::delete('/notifications/{id}', [NotificationController::class, 'destroy'])->name('admin.notifications.destroy');

    Route::get('/subjects', [SubjectController::class, 'index'])->name('admin.subjects.index');
    Route::post('/subjects', [SubjectController::class, 'store'])->name('admin.subjects.store');
    Route::post('/subjects/bulk', [SubjectController::class, 'bulkAction'])->name('admin.subjects.bulk');
    Route::get('/subjects/{id}', [SubjectController::class, 'show'])->name('admin.subjects.show');
    Route::match(['put', 'patch'], '/subjects/{id}', [SubjectController::class, 'update'])->name('admin.subjects.update');
    Route::delete('/subjects/{id}', [SubjectController::class, 'destroy'])->name('admin.subjects.destroy');
});
