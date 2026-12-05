<?php

declare(strict_types=1);

namespace App\Providers;

use App\Support\Modules\ModuleRegistry;
use App\View\Composers\NavigationComposer;
use App\View\Composers\SchoolIdentityComposer;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(
            ModuleRegistry::class,
            fn ($app) => new ModuleRegistry($app, config('modules.modules', [])),
        );

        // Load helper global functions (sisko_*, dll.)
        $helpers = app_path('Support/helpers.php');
        if (file_exists($helpers)) {
            require_once $helpers;
        }
    }

    public function boot(): void
    {
        View::composer('layouts.app', NavigationComposer::class);
        View::composer('layouts.app', SchoolIdentityComposer::class);
    }
}
