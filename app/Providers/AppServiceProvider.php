<?php

namespace App\Providers;

use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\ServiceProvider;
use View;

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
        //
        Schema::defaultStringLength(191);
        View::share('carpeta', '/sic');
        View::share('version', '01.90');
        View::share('vapp', '2026.05.2026');
        Blade::componentNamespace('App\\View\\Components\\Form', 'form');
    }
}
