<?php

namespace App\Http\Controllers\Site;

use App\Services\Site\Mailer;

/** Settings: plan start and money rules, email reminders, your account, downloads of your data. */
class SettingsController extends SiteController
{
    public function show()
    {
        return view('site.pages.settings', [
            'sc' => Mailer::config(),
            'mailReady' => Mailer::ready(),
            'siteMail' => Mailer::siteReady(),
            'mailErr' => (string) setting('reminders_error', ''),
        ]);
    }
}
