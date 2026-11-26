<?php

namespace App\Providers;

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
        \Illuminate\Pagination\Paginator::defaultView('jaju.pagination');
        \Illuminate\Support\Facades\View::composer(['jaju.*', 'admin.*'], function ($view) {
            $view->with('settings', \App\Support\Shop::settings());
        });
        \Illuminate\Auth\Notifications\ResetPassword::createUrlUsing(fn ($user, $token) => url('/reset-password/'.$token).'?email='.rawurlencode($user->email));
    }
}
