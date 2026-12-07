<?php

namespace App\Providers;

use Illuminate\Support\Facades\Gate;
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
        // "Settings" menu (HPP / DPP docházka) sudhu ei email er user dekhte o use korte parbe.
        Gate::define('settings.access', function ($user) {
            return strcasecmp((string) $user->email, 'haider.cse7644@gmail.com') === 0;
        });
    }
}
