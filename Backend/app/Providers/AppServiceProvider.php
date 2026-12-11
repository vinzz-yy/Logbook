<?php

namespace App\Providers;

use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // The authored frontend lives outside the Laravel resources directory.
        $frontendViews = base_path('../Frontend/views');

        View::addLocation($frontendViews);
        View::addNamespace('errors', $frontendViews.'/errors');

        Paginator::useBootstrapFive();
    }
}
