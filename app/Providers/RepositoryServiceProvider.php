<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;

class RepositoryServiceProvider extends ServiceProvider
{
    /**
     * Register services.
     */
    public function register(): void
    {
        $this->app->bind(
            \App\Repositories\Interfaces\UserRepositoryInterface::class,
            \App\Repositories\Eloquent\UserRepository::class
        );
        $this->app->bind(
            \App\Repositories\Interfaces\LeaveRepositoryInterface::class,
            \App\Repositories\Eloquent\LeaveRepository::class
        );
        $this->app->bind(
            \App\Repositories\Interfaces\QuotaRepositoryInterface::class,
            \App\Repositories\Eloquent\QuotaRepository::class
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
