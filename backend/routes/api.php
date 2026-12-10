<?php

use App\Http\Controllers\Api\V1\Auth\AuthController;
use App\Http\Controllers\Api\V1\Auth\TeacherProfileController;
use App\Http\Controllers\Api\V1\Teacher\ChapterController;
use App\Http\Controllers\Api\V1\Teacher\ExamController;
use App\Http\Controllers\Api\V1\Teacher\QuestionController;
use App\Http\Controllers\Api\V1\Teacher\StudentController;
use App\Http\Controllers\Api\V1\Teacher\SubjectController;
use App\Http\Controllers\Api\V1\Teacher\TeacherDashboardController;
use App\Http\Controllers\Api\V1\Teacher\TeacherResultController;
use Illuminate\Support\Facades\Route;

Route::get('/test-connection', function () {
    return response()->json([
        'status' => 'success',
        'message' => 'Tuyệt vời! React đã kết nối thành công với Laravel API.',
    ]);
});

Route::prefix('v1/auth')->group(function (): void {
    Route::post('login', [AuthController::class, 'login']);

    Route::middleware('auth:sanctum')->group(function (): void {
        Route::get('me', [AuthController::class, 'me']);
        Route::post('logout', [AuthController::class, 'logout']);
    });
});

Route::prefix('v1/teacher')
    ->middleware(['auth:sanctum', 'role:teacher,admin'])
    ->group(function (): void {
        // 1. Cài đặt tài khoản Giảng viên
        Route::put('profile', [TeacherProfileController::class, 'update']);
        Route::put('password', [TeacherProfileController::class, 'changePassword']);

        // 2. Môn học & Chương
        Route::apiResource('subjects', SubjectController::class);
        Route::get('subjects/{subject}/chapters', [ChapterController::class, 'index']);
        Route::post('subjects/{subject}/chapters', [ChapterController::class, 'store']);
        Route::apiResource('chapters', ChapterController::class)->only(['show', 'update', 'destroy']);

        // 3. Sinh viên (chỉ xem - read-only)
        Route::apiResource('students', StudentController::class)->only(['index', 'show']);

        // 4. Ngân hàng câu hỏi (thuần chọn 1 trong 4 đáp án)
        Route::post('questions/batch-delete', [QuestionController::class, 'batchDelete']);
        Route::post('questions/upload-image', [QuestionController::class, 'uploadImage']);
        Route::apiResource('questions', QuestionController::class);

        // 5. Quản lý Đề thi & Ma trận trộn đề
        Route::post('exams/auto-generate', [ExamController::class, 'autoGenerate']);
        Route::patch('exams/{exam}/status', [ExamController::class, 'updateStatus']);
        Route::put('exams/{exam}/questions', [ExamController::class, 'syncQuestions']);
        Route::put('exams/{exam}/criteria', [ExamController::class, 'syncCriteria']);
        Route::apiResource('exams', ExamController::class);

        // 6. Kết quả thi & Dashboard Giảng viên
        Route::get('results/sessions', [TeacherResultController::class, 'sessions']);
        Route::get('results/sessions/{examSession}', [TeacherResultController::class, 'sessionResults']);
        Route::get('results/{examResult}', [TeacherResultController::class, 'show']);
        Route::get('dashboard', [TeacherDashboardController::class, 'index']);
    });
