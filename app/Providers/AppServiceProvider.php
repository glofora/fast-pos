<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Routing\Router;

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
        \Livewire\Livewire::addPersistentMiddleware([
            \App\Http\Middleware\EnsureUserIsAdmin::class,
            \App\Http\Middleware\EnsureUserIsSuperAdmin::class,
            \App\Http\Middleware\EnsureShiftIsOpen::class,
        ]);

        /** @var Router $router */
        $router = $this->app['router'];
        $router->aliasMiddleware('admin', \App\Http\Middleware\EnsureUserIsAdmin::class);
        $router->aliasMiddleware('superadmin', \App\Http\Middleware\EnsureUserIsSuperAdmin::class);
        $router->aliasMiddleware('shift.open', \App\Http\Middleware\EnsureShiftIsOpen::class);
    }
}
