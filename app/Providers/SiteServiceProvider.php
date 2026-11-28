<?php

namespace App\Providers;

use App\Console\Commands\Site\ImportLegacy;
use App\Console\Commands\Site\MakeSeeder;
use App\Console\Commands\Site\SendReminders;
use App\Support\Site\SiteDb;
use Illuminate\Database\Events\StatementPrepared;
use Illuminate\Foundation\Http\Middleware\TrimStrings;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;
use PDO;

/**
 * The site app (landing page, sign-up, and each user's Anchor Plan):
 * rows as arrays for its queries, its Blade components (<x-site::form>, ...), and its console commands.
 */
class SiteServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        // The site's password fields are kept exactly as typed (the framework trims every other field).
        TrimStrings::except(['password2', 'current', 'new', 'new2', 'smtp_pass']);

        Event::listen(StatementPrepared::class, function (StatementPrepared $event) {
            if (SiteDb::active()) {
                $event->statement->setFetchMode(PDO::FETCH_ASSOC);
            }
        });

        Blade::anonymousComponentPath(resource_path('views/site/components'), 'site');

        if ($this->app->runningInConsole()) {
            $this->commands([SendReminders::class, ImportLegacy::class, MakeSeeder::class]);
        }
    }
}
