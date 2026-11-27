<?php

namespace App\Http\Middleware\Site;

use App\Services\Site\Install;
use App\Services\Site\Loans;
use App\Services\Site\Payments;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * On every signed-in request of the site app: make sure the user has their plan (a no-op once they do),
 * remember the app's address (for links in reminder emails), send their due reminders once a day,
 * and add last month's unpaid interest to loans where it adds up (no-op when already done).
 */
class DailyHousekeeping
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! setting('start')) {
            Install::seedUser(uid()); // e.g. an account made outside the sign-up page
        }
        $appUrl = url('/').'/';
        if (setting('app_url') !== $appUrl) {
            set_setting('app_url', $appUrl);
        }
        Payments::maybeSendReminders();
        Loans::applyInterest();

        return $next($request);
    }
}
