<?php

namespace App\Providers;

use App\Repositories\Contracts\ExamResultRepositoryInterface;
use App\Repositories\Contracts\ExamSessionRepositoryInterface;
use App\Repositories\Contracts\StudentAnswerRepositoryInterface;
use App\Repositories\Contracts\UserRepositoryInterface;
use App\Repositories\Eloquent\ExamResultRepository;
use App\Repositories\Eloquent\ExamSessionRepository;
use App\Repositories\Eloquent\StudentAnswerRepository;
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
    }

    /**
     * Bootstrap services.
     */
    public function boot(): void
    {
        //
    }
}
