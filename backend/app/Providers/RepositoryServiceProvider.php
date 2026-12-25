<?php

namespace App\Providers;

use App\Repositories\Contracts\ChapterRepositoryInterface;
use App\Repositories\Contracts\DashboardRepositoryInterface;
use App\Repositories\Contracts\ExamRepositoryInterface;
use App\Repositories\Contracts\ExamResultRepositoryInterface;
use App\Repositories\Contracts\ExamSessionRepositoryInterface;
use App\Repositories\Contracts\NotificationRepositoryInterface;
use App\Repositories\Contracts\PasswordResetTokenRepositoryInterface;
use App\Repositories\Contracts\QuestionRepositoryInterface;
use App\Repositories\Contracts\StudentAnswerRepositoryInterface;
use App\Repositories\Contracts\SubjectRepositoryInterface;
use App\Repositories\Contracts\UserRepositoryInterface;
use App\Repositories\Eloquent\ChapterRepository;
use App\Repositories\Eloquent\DashboardRepository;
use App\Repositories\Eloquent\ExamRepository;
use App\Repositories\Eloquent\ExamResultRepository;
use App\Repositories\Eloquent\ExamSessionRepository;
use App\Repositories\Eloquent\NotificationRepository;
use App\Repositories\Eloquent\PasswordResetTokenRepository;
use App\Repositories\Eloquent\QuestionRepository;
use App\Repositories\Eloquent\StudentAnswerRepository;
use App\Repositories\Eloquent\SubjectRepository;
use App\Repositories\Eloquent\UserRepository;
use Illuminate\Support\ServiceProvider;

class RepositoryServiceProvider extends ServiceProvider
{
    /**
     * Register services.
     */
    public function register(): void
    {
        $this->app->bind(
            UserRepositoryInterface::class,
            UserRepository::class,
        );

        $this->app->bind(
            ExamSessionRepositoryInterface::class,
            ExamSessionRepository::class,
        );

        $this->app->bind(
            ExamResultRepositoryInterface::class,
            ExamResultRepository::class,
        );

        $this->app->bind(
            StudentAnswerRepositoryInterface::class,
            StudentAnswerRepository::class,
        );

        $this->app->bind(ChapterRepositoryInterface::class, ChapterRepository::class);
        $this->app->bind(DashboardRepositoryInterface::class, DashboardRepository::class);
        $this->app->bind(ExamRepositoryInterface::class, ExamRepository::class);
        $this->app->bind(NotificationRepositoryInterface::class, NotificationRepository::class);
        $this->app->bind(QuestionRepositoryInterface::class, QuestionRepository::class);
        $this->app->bind(SubjectRepositoryInterface::class, SubjectRepository::class);
        $this->app->bind(PasswordResetTokenRepositoryInterface::class, PasswordResetTokenRepository::class);
    }

    /**
     * Bootstrap services.
     */
    public function boot(): void
    {
        //
    }
}
