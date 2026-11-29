<?php

namespace App\Providers;

use App\Models\AppData;
use App\Models\Institute;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\ServiceProvider;
//vpx_imports
class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // The px code generators (px:crud, px:form, px:modal, ...) are a developer tool: they are loaded only on a
        // local machine that has the vpx package mapped in composer.local.json, never on a live install.
        if ($this->app->runningInConsole() && $this->app->environment('local') && class_exists(\Vpx\PxCommands\PxCommandsServiceProvider::class)) {
            $this->app->register(\Vpx\PxCommands\PxCommandsServiceProvider::class);
        }
        //vpx_app_register_service_providers
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //vpx_binds
        Paginator::useBootstrapFive();
        \Illuminate\Support\Facades\View::composer('admin.includes._fragments._human-resources', function ($view) {
            $view->with('data', ['userRoles' => \App\Models\AdminUserRole::select(['id', 'code', 'name'])->get()]);
        });
    }
}
