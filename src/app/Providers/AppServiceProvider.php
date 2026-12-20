<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\View;
use App\Support\Settings;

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
        // Plain <ul class="pagination"> markup, styled in public/css/app.css
        Paginator::useBootstrapFour();

        // الإعدادات من صفحة الإعدادات (البريد والتنبيهات واسم التطبيق)
        Settings::applyToConfig();

        View::composer('*', function ($view) {
            static $brand = null;
            $brand ??= ['appName' => Settings::appName(), 'appLogo' => Settings::logoUrl(), 'appTagline' => Settings::tagline()];
            $view->with($brand);
        });

        Gate::before(function ($user, $ability) {
            return $user->hasRole('Super Admin') ? true : null;
        });
    }
}
