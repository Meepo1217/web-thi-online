<?php

use App\Http\Controllers\Api\V1\Admin\ChapterController as AdminChapterController;
use App\Http\Controllers\Api\V1\Admin\DashboardController;
use App\Http\Controllers\Api\V1\Admin\ExamController as AdminExamController;
use App\Http\Controllers\Api\V1\Admin\NotificationController;
use App\Http\Controllers\Api\V1\Admin\QuestionController as AdminQuestionController;
use App\Http\Controllers\Api\V1\Admin\SubjectController as AdminSubjectController;
use App\Http\Controllers\Api\V1\Admin\UserController;
use App\Http\Controllers\Api\V1\Auth\AuthController;
use App\Http\Controllers\Api\V1\Auth\PasswordResetController;
use App\Http\Controllers\Api\V1\Auth\TeacherProfileController;
use App\Http\Controllers\Api\V1\Shared\SystemVisitController;
use App\Http\Controllers\Api\V1\Student\StudentAuthController;
use App\Http\Controllers\Api\V1\Student\StudentExamController;
use App\Http\Controllers\Api\V1\Student\StudentProfileController;
use App\Http\Controllers\Api\V1\Student\StudentQuestionController;
use App\Http\Controllers\Api\V1\Student\StudentResultController;
use App\Http\Controllers\Api\V1\Teacher\ChapterController;
use App\Http\Controllers\Api\V1\Teacher\ExamController;
use App\Http\Controllers\Api\V1\Teacher\ExamSessionController;
use App\Http\Controllers\Api\V1\Teacher\ExamViolationController;
use App\Http\Controllers\Api\V1\Teacher\QuestionController;
use App\Http\Controllers\Api\V1\Teacher\StudentController;
use App\Http\Controllers\Api\V1\Teacher\SubjectController;
use App\Http\Controllers\Api\V1\Teacher\TeacherDashboardController;
use App\Http\Controllers\Api\V1\Teacher\TeacherResultController;
use App\Http\Controllers\Api\V1\Teacher\TemplateController;
use Illuminate\Support\Facades\Route;

Route::get('/test-connection', function () {
    return response()->json([
        'status' => 'success',
        'message' => 'Tuyệt vời! React đã kết nối thành công với Laravel API.',
    ]);
});

Route::prefix('v1/auth')->group(function (): void {
    Route::post('login', [AuthController::class, 'login']);
    Route::post('password/forgot', [PasswordResetController::class, 'forgot'])
        ->middleware('throttle:6,1');
    Route::post('password/verify-otp', [PasswordResetController::class, 'verify'])
        ->middleware('throttle:10,1');
    Route::post('password/reset', [PasswordResetController::class, 'reset'])
        ->middleware('throttle:10,1');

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
        Route::get('questions/random', [QuestionController::class, 'random']);
        Route::get('questions/random-stats', [QuestionController::class, 'randomStats']);
        Route::get('questions/export-excel', [QuestionController::class, 'exportExcel']);
        Route::post('questions/batch-delete', [QuestionController::class, 'batchDelete']);
        Route::post('questions/upload-image', [QuestionController::class, 'uploadImage']);
        Route::post('questions/import-excel', [QuestionController::class, 'importExcel']);
        Route::post('questions/import-word', [QuestionController::class, 'importWord']);
        Route::apiResource('questions', QuestionController::class);

        // 5. Quản lý Đề thi & Ma trận trộn đề
        Route::post('exams/auto-generate', [ExamController::class, 'autoGenerate']);
        Route::post('exams/{exam}/import-excel', [ExamController::class, 'importExcel']);
        Route::post('exams/{exam}/import-word', [ExamController::class, 'importWord']);
        Route::get('exams/{exam}/export-word', [ExamController::class, 'exportWord']);
        Route::get('exams/{exam}/export-excel', [ExamController::class, 'exportExcel']);
        Route::patch('exams/{exam}/status', [ExamController::class, 'updateStatus']);
        Route::put('exams/{exam}/questions', [ExamController::class, 'syncQuestions']);
        Route::put('exams/{exam}/criteria', [ExamController::class, 'syncCriteria']);
        Route::apiResource('exams', ExamController::class);

        // 6. Kết quả thi & Dashboard Giảng viên
        Route::get('results/sessions', [TeacherResultController::class, 'sessions']);
        Route::get('results/sessions/{examSession}/export-excel', [TeacherResultController::class, 'exportSessionExcel']);
        Route::get('results/sessions/{examSession}', [TeacherResultController::class, 'sessionResults']);
        Route::get('results/{examResult}/violations', [ExamViolationController::class, 'indexByResult']);
        Route::post('results/{examResult}/warn', [ExamViolationController::class, 'warn']);
        Route::post('results/{examResult}/collect', [ExamViolationController::class, 'collect']);
        Route::post('results/{examResult}/disqualify', [ExamViolationController::class, 'disqualify']);
        Route::get('results/{examResult}', [TeacherResultController::class, 'show']);
        Route::get('dashboard', [TeacherDashboardController::class, 'index']);

        // 7. Quản lý Ca thi, Giám sát phòng thi & Chống gian lận
        Route::get('sessions/{examSession}/monitor', [ExamViolationController::class, 'monitor']);
        Route::patch('sessions/{examSession}/extend-time', [ExamSessionController::class, 'extendTime']);
        Route::post('sessions/{examSession}/force-end', [ExamSessionController::class, 'forceEnd']);
        Route::apiResource('sessions', ExamSessionController::class)->parameters(['sessions' => 'examSession']);

        // 8. Tải bộ khung mẫu Excel (.xlsx) & Word (.docx)
        Route::get('templates/{type}/{format}', [TemplateController::class, 'download']);
    });

Route::prefix('v1/student')
    ->middleware(['auth:sanctum', 'role:student'])
    ->group(function (): void {
        Route::post('results/{examResult}/violations', [ExamViolationController::class, 'record']);
    });

// Student portal routes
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

// Notification & Admin portal routes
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

    Route::get('/subjects', [AdminSubjectController::class, 'index'])->name('admin.subjects.index');
    Route::post('/subjects', [AdminSubjectController::class, 'store'])->name('admin.subjects.store');
    Route::post('/subjects/bulk', [AdminSubjectController::class, 'bulkAction'])->name('admin.subjects.bulk');
    Route::get('/exams', [AdminExamController::class, 'index'])->name('admin.exams.index');
    Route::post('/exams', [AdminExamController::class, 'store'])->name('admin.exams.store');
    Route::post('/exams/bulk', [AdminExamController::class, 'bulkAction'])->name('admin.exams.bulk');
    Route::patch('/exams/{id}/status', [AdminExamController::class, 'updateStatus'])->name('admin.exams.update-status');
    Route::get('/exams/{id}', [AdminExamController::class, 'show'])->name('admin.exams.show');
    Route::match(['put', 'patch'], '/exams/{id}', [AdminExamController::class, 'update'])->name('admin.exams.update');
    Route::delete('/exams/{id}', [AdminExamController::class, 'destroy'])->name('admin.exams.destroy');
    Route::get('/subjects/{subjectId}/chapters', [AdminChapterController::class, 'index'])->name('admin.subjects.chapters.index');
    Route::post('/subjects/{subjectId}/chapters', [AdminChapterController::class, 'store'])->name('admin.subjects.chapters.store');
    Route::get('/subjects/{subjectId}/chapters/{chapterId}', [AdminChapterController::class, 'show'])->name('admin.subjects.chapters.show');
    Route::put('/subjects/{subjectId}/chapters/{chapterId}', [AdminChapterController::class, 'update'])->name('admin.subjects.chapters.update');
    Route::delete('/subjects/{subjectId}/chapters/{chapterId}', [AdminChapterController::class, 'destroy'])->name('admin.subjects.chapters.destroy');
    Route::get('/chapters/{chapterId}/questions', [AdminQuestionController::class, 'index'])->name('admin.chapters.questions.index');
    Route::post('/chapters/{chapterId}/questions', [AdminQuestionController::class, 'store'])->name('admin.chapters.questions.store');
    Route::get('/chapters/{chapterId}/questions/{questionId}', [AdminQuestionController::class, 'show'])->name('admin.chapters.questions.show');
    Route::put('/chapters/{chapterId}/questions/{questionId}', [AdminQuestionController::class, 'update'])->name('admin.chapters.questions.update');
    Route::delete('/chapters/{chapterId}/questions/{questionId}', [AdminQuestionController::class, 'destroy'])->name('admin.chapters.questions.destroy');
    Route::get('/subjects/{id}', [AdminSubjectController::class, 'show'])->name('admin.subjects.show');
    Route::match(['put', 'patch'], '/subjects/{id}', [AdminSubjectController::class, 'update'])->name('admin.subjects.update');
    Route::delete('/subjects/{id}', [AdminSubjectController::class, 'destroy'])->name('admin.subjects.destroy');
});
