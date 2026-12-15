<?php

namespace App\Providers;

use App\Models\User;
use App\Policies\StudentPolicy;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Gate::policy(User::class, StudentPolicy::class);

        RateLimiter::for('student-login', function (Request $request): Limit {
            $identifier = Str::transliterate(
                Str::lower($request->string('identifier')->trim()->toString()),
            );

            return Limit::perMinute(5)->by($identifier.'|'.$request->ip());
        });
    }
}
