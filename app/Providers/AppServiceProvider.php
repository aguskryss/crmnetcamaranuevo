<?php

namespace App\Providers;

use App\Http\Controllers\OnlineUserController;
use Illuminate\Pagination\Paginator;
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
        Paginator::useBootstrapFive();

        View::composer('components.layouts.app', function ($view): void {
            $view->with('onlineUsers', OnlineUserController::onlineUsers(auth()->user()));
        });
    }
}
