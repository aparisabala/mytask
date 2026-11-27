<?php

namespace App\Console\Commands\Site;

use App\Models\User;
use App\Services\Site\Mailer;
use App\Services\Site\Payments;
use App\Support\Site\Owner;
use Illuminate\Console\Command;
use Throwable;

/**
 * Sends due payment reminders by email, for every user who has set up email in Settings.
 * Safe to run any number of times: each due date is reminded once. Scheduled daily in routes/console.php.
 */
class SendReminders extends Command
{
    protected $signature = 'reminders:send';

    protected $description = 'Email reminders for payments that are due soon, for every site user (run daily)';

    public function handle(): int
    {
        $failed = 0;
        User::query()->orderBy('id')->each(function (User $user) use (&$failed) {
            Owner::as((int) $user->id, function () use ($user, &$failed) {
                if (! Mailer::ready()) {
                    return;
                }
                try {
                    $n = Payments::sendDueReminders();
                    set_setting('reminders_checked', today_ymd());
                    set_setting('reminders_error', '');
                    $this->line(date('Y-m-d H:i')." {$user->email}: ".($n ? "reminder sent for $n payment(s)" : 'nothing due'));
                } catch (Throwable $e) {
                    set_setting('reminders_error', date('j M H:i').': '.$e->getMessage());
                    $this->error("{$user->email}: failed: ".$e->getMessage());
                    $failed++;
                }
            });
        });

        return $failed ? self::FAILURE : self::SUCCESS;
    }
}
