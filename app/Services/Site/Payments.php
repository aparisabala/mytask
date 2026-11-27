<?php

namespace App\Services\Site;

use App\Support\Site\SiteDb as DB;
use DateTimeImmutable;
use Throwable;

/*
 * Payment dates: anything with a due date (loan instalment, rent, bill), once, monthly or yearly.
 * Each due date can be marked paid. One email reminder per due date when it is remind_days away (default 10),
 * sent by sendDueReminders(): daily by `php artisan reminders:send`, and at most once a day when the app is opened.
 */
class Payments
{
    /** Due dates of a payment between $from and $to (inclusive, Y-m-d). Monthly on the 31st falls on the month's last day. */
    public static function occurrences(array $p, string $from, string $to): array
    {
        if ($p['repeat_kind'] === 'once') {
            return ($p['due'] >= $from && $p['due'] <= $to) ? [$p['due']] : [];
        }
        $first = new DateTimeImmutable($p['due']);
        $day = (int) $first->format('j');
        $step = $p['repeat_kind'] === 'yearly' ? 12 : 1;
        $out = [];
        for ($i = 0; $i < 1200; $i++) {
            $m = $first->modify('first day of this month')->modify('+'.($i * $step).' months');
            $d = $m->setDate((int) $m->format('Y'), (int) $m->format('n'), min($day, (int) $m->format('t')))->format('Y-m-d');
            if ($d > $to) {
                break;
            }
            if ($d >= $from) {
                $out[] = $d;
            }
        }

        return $out;
    }

    /**
     * Due dates from $from to $to across all active payments, oldest first:
     * [payment, due, days (from today, negative = overdue), paid (bool), reminded (bool)].
     */
    public static function schedule(string $from, string $to, ?string $today = null): array
    {
        $today ??= today_ymd();
        $paid = $sent = [];
        foreach (DB::select('SELECT payment_id, due FROM payment_done WHERE user_id = ? AND due BETWEEN ? AND ?', [uid(), $from, $to]) as $r) {
            $paid[$r['payment_id'].'|'.$r['due']] = true;
        }
        foreach (DB::select('SELECT payment_id, due FROM reminder_log WHERE user_id = ? AND due BETWEEN ? AND ?', [uid(), $from, $to]) as $r) {
            $sent[$r['payment_id'].'|'.$r['due']] = true;
        }
        $out = [];
        foreach (DB::select('SELECT p.*, l.lender FROM payments p LEFT JOIN loans l ON l.id = p.loan_id WHERE p.user_id = ? AND p.active = 1', [uid()]) as $p) {
            foreach (self::occurrences($p, $from, $to) as $d) {
                $k = $p['id'].'|'.$d;
                $out[] = ['payment' => $p, 'due' => $d, 'days' => days_between($today, $d), 'paid' => isset($paid[$k]), 'reminded' => isset($sent[$k])];
            }
        }
        usort($out, fn ($a, $b) => [$a['due'], $a['payment']['title']] <=> [$b['due'], $b['payment']['title']]);

        return $out;
    }

    /** Unpaid due dates from the overdue look-back up to $days ahead. */
    public static function open(int $days, ?string $today = null): array
    {
        $today ??= today_ymd();
        $from = date('Y-m-d', strtotime("$today -".config('site.overdue_lookback_days').' days'));

        return array_values(array_filter(self::schedule($from, date('Y-m-d', strtotime("$today +$days days")), $today), fn ($o) => ! $o['paid']));
    }

    /** The next unpaid due date that isn't late yet, from a list made by open(). */
    public static function next(array $open): ?array
    {
        foreach ($open as $o) {
            if ($o['days'] >= 0) {
                return $o;
            }
        }

        return null;
    }

    /** Due dates that need a reminder today: unpaid, not yet reminded, within the payment's reminder window, not past. */
    public static function remindersDue(?string $today = null): array
    {
        $today ??= today_ymd();

        return array_values(array_filter(self::open(60, $today),
            fn ($o) => ! $o['reminded'] && $o['days'] >= 0 && $o['days'] <= (int) $o['payment']['remind_days']));
    }

    public static function reminderEmail(array $items): array
    {
        $line = fn ($o) => '• '.$o['payment']['title'].($o['payment']['amount'] !== null ? ' — '.money((float) $o['payment']['amount']) : '')
            .' — due '.date('D j M Y', strtotime($o['due'])).' ('.($o['days'] === 0 ? 'today' : 'in '.plural_days($o['days'])).')'
            .($o['payment']['note'] !== '' ? "\n  ".$o['payment']['note'] : '');
        $first = $items[0];
        $subject = count($items) === 1
            ? 'Payment reminder: '.$first['payment']['title'].' due '.date('j M', strtotime($first['due']))
            : count($items).' payments due soon (first on '.date('j M', strtotime($first['due'])).')';
        $url = (string) setting('app_url', '');
        $body = "Coming up:\n\n".implode("\n", array_map($line, $items))."\n\n"
            .($url !== '' ? 'Mark them paid in Money → Payments due: '.rtrim($url, '/')."/money#upcoming\n\n" : '')
            ."— Steady Ground\n";

        return [$subject, $body];
    }

    /** Sends one email for everything due for a reminder and records it, so nothing is sent twice. */
    public static function sendDueReminders(?string $today = null): int
    {
        $items = self::remindersDue($today);
        if (! $items) {
            return 0;
        }
        [$subject, $body] = self::reminderEmail($items);
        Mailer::send(Mailer::config()['to'], $subject, $body);
        foreach ($items as $o) {
            DB::insert('INSERT IGNORE INTO reminder_log(user_id, payment_id, due, sent_at) VALUES (?, ?, ?, NOW())', [uid(), $o['payment']['id'], $o['due']]);
        }

        return count($items);
    }

    /** Called on page loads: at most once a day, send due reminders if email is set up. Never breaks the page. */
    public static function maybeSendReminders(): void
    {
        if (setting('reminders_checked') === today_ymd() || ! Mailer::ready() || time() < (int) setting('reminders_retry_at', 0)) {
            return;
        }
        set_setting('reminders_checked', today_ymd());
        try {
            self::sendDueReminders();
            set_setting('reminders_error', '');
        } catch (Throwable $e) {
            set_setting('reminders_error', date('j M H:i').': '.$e->getMessage());
            set_setting('reminders_checked', '');                      // not done today…
            set_setting('reminders_retry_at', (string) (time() + 3600)); // …but don't slow every page: retry in an hour
        }
    }
}
