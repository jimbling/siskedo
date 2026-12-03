<?php

declare(strict_types=1);

namespace App\Providers;

use App\Support\Modules\ModuleRegistry;
use App\View\Composers\NavigationComposer;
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
    }

    public function boot(): void
    {
        View::composer('layouts.app', NavigationComposer::class);
    }
}
