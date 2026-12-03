<?php

namespace App\Providers;

use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\ServiceProvider;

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
        // utf8mb4 indexes: varchar(255) PK can exceed older MySQL/MariaDB key limits
        Schema::defaultStringLength(191);

        // App UI is Bootstrap; Laravel defaults to Tailwind pagination markup.
        Paginator::useBootstrapFive();
    }
}
