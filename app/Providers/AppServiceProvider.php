<?php

namespace App\Providers;

use App\Models\Job;
use App\Policies\JobPolicy;
use App\Repositories\Contracts\JobRepositoryInterface;
use App\Repositories\JobRepository;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Bind interfaces to concrete implementations.
     */
    public function register(): void
    {
        $this->app->bind(JobRepositoryInterface::class, JobRepository::class);
    }

    public function boot(): void
    {
        Gate::policy(Job::class, JobPolicy::class);

        RateLimiter::for('api', function (Request $request) {
            return Limit::perMinute(60)->by($request->user()?->id ?: $request->ip());
        });
    }
}
