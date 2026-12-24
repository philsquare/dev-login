<?php

namespace Philsquare\DevLogin;

use Filament\Support\Facades\FilamentView;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Philsquare\DevLogin\Http\LoginController;

class DevLoginServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/dev-login.php', 'dev-login');

        $this->app->singleton(DevLogin::class);
    }

    public function boot(): void
    {
        $this->loadViewsFrom(__DIR__.'/../resources/views', 'dev-login');

        $this->publishes([
            __DIR__.'/../config/dev-login.php' => config_path('dev-login.php'),
        ], 'dev-login-config');

        // Off means absent: no route to call and nothing drawn.
        if (! $this->app->make(DevLogin::class)->enabled()) {
            return;
        }

        $this->registerRoute();
        $this->registerFilamentButton();
    }

    protected function registerRoute(): void
    {
        if ($this->app->routesAreCached()) {
            return;
        }

        Route::post(config('dev-login.path'), LoginController::class)
            ->middleware(config('dev-login.middleware'))
            ->name('dev-login');
    }

    protected function registerFilamentButton(): void
    {
        if (! config('dev-login.filament.enabled') || ! class_exists(FilamentView::class)) {
            return;
        }

        FilamentView::registerRenderHook(
            config('dev-login.filament.hook'),
            fn (): View => view('dev-login::filament'),
        );
    }
}
