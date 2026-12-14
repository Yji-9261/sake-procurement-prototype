<?php

namespace App\Providers;

use App\View\Composers\SakeComposer;
use Illuminate\Support\Facades\View;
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
        View::composer([
            'sakes.index',
            'sakes.create',
            'sakes.edit',
            'sakes.receipt',
        ], SakeComposer::class);
    }
}
