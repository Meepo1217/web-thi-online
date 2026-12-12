<?php

use App\Http\Controllers\Api\ChapterController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\ExamController;
use App\Http\Controllers\Api\NotificationController;
use App\Http\Controllers\Api\QuestionController;
use App\Http\Controllers\Api\SubjectController;
use App\Http\Controllers\Api\SystemVisitController;
use App\Http\Controllers\Api\UserController;
use Illuminate\Support\Facades\Route;

// Đảm bảo không viết sai chính tả đường dẫn: /test-connection
Route::get('/test-connection', function () {
    return response()->json([
        'status' => 'success',
        'message' => 'Tuyệt vời! React đã kết nối thành công với Laravel API.',
    ]);
});

Route::prefix('notifications')->group(function (): void {
    Route::get('/', [NotificationController::class, 'userIndex'])->name('notifications.index');
    Route::patch('/read-all', [NotificationController::class, 'markAllAsRead'])->name('notifications.read-all');
    Route::patch('/{id}/read', [NotificationController::class, 'markAsRead'])->name('notifications.read');
});

Route::post('/system-visits', [SystemVisitController::class, 'store'])
    ->middleware('throttle:60,1')
    ->name('system-visits.store');

Route::prefix('admin')->group(function (): void {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('admin.dashboard.index');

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
    Route::get('/exams', [ExamController::class, 'index'])->name('admin.exams.index');
    Route::post('/exams', [ExamController::class, 'store'])->name('admin.exams.store');
    Route::post('/exams/bulk', [ExamController::class, 'bulkAction'])->name('admin.exams.bulk');
    Route::patch('/exams/{id}/status', [ExamController::class, 'updateStatus'])->name('admin.exams.update-status');
    Route::get('/exams/{id}', [ExamController::class, 'show'])->name('admin.exams.show');
    Route::match(['put', 'patch'], '/exams/{id}', [ExamController::class, 'update'])->name('admin.exams.update');
    Route::delete('/exams/{id}', [ExamController::class, 'destroy'])->name('admin.exams.destroy');
    Route::get('/subjects/{subjectId}/chapters', [ChapterController::class, 'index'])->name('admin.subjects.chapters.index');
    Route::post('/subjects/{subjectId}/chapters', [ChapterController::class, 'store'])->name('admin.subjects.chapters.store');
    Route::get('/subjects/{subjectId}/chapters/{chapterId}', [ChapterController::class, 'show'])->name('admin.subjects.chapters.show');
    Route::put('/subjects/{subjectId}/chapters/{chapterId}', [ChapterController::class, 'update'])->name('admin.subjects.chapters.update');
    Route::delete('/subjects/{subjectId}/chapters/{chapterId}', [ChapterController::class, 'destroy'])->name('admin.subjects.chapters.destroy');
    Route::get('/chapters/{chapterId}/questions', [QuestionController::class, 'index'])->name('admin.chapters.questions.index');
    Route::post('/chapters/{chapterId}/questions', [QuestionController::class, 'store'])->name('admin.chapters.questions.store');
    Route::get('/chapters/{chapterId}/questions/{questionId}', [QuestionController::class, 'show'])->name('admin.chapters.questions.show');
    Route::put('/chapters/{chapterId}/questions/{questionId}', [QuestionController::class, 'update'])->name('admin.chapters.questions.update');
    Route::delete('/chapters/{chapterId}/questions/{questionId}', [QuestionController::class, 'destroy'])->name('admin.chapters.questions.destroy');
    Route::get('/subjects/{id}', [SubjectController::class, 'show'])->name('admin.subjects.show');
    Route::match(['put', 'patch'], '/subjects/{id}', [SubjectController::class, 'update'])->name('admin.subjects.update');
    Route::delete('/subjects/{id}', [SubjectController::class, 'destroy'])->name('admin.subjects.destroy');
});
