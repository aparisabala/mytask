<?php
declare(strict_types=1);

/*
 * Payment dates: anything with a due date (loan instalment, rent, bill), once, monthly or yearly.
 * Each due date can be marked paid. One email reminder per due date when it is remind_days away (default 10),
 * sent by send_due_reminders(): daily from tools/send-reminders.php, and at most once a day when the app is opened.
 */

const PAY_REPEATS = ['once' => 'Once', 'monthly' => 'Every month', 'yearly' => 'Every year'];
const REMIND_DAYS_DEFAULT = 10;
const OVERDUE_LOOKBACK_DAYS = 120;

/** Due dates of a payment between $from and $to (inclusive, Y-m-d). Monthly on the 31st falls on the month's last day. */
function pay_occurrences(array $p, string $from, string $to): array
{
    if ($p['repeat_kind'] === 'once') return ($p['due'] >= $from && $p['due'] <= $to) ? [$p['due']] : [];
    $first = new DateTimeImmutable($p['due']);
    $day = (int)$first->format('j');
    $step = $p['repeat_kind'] === 'yearly' ? 12 : 1;
    $out = [];
    for ($i = 0; $i < 1200; $i++) {
        $m = $first->modify('first day of this month')->modify('+' . ($i * $step) . ' months');
        $d = $m->setDate((int)$m->format('Y'), (int)$m->format('n'), min($day, (int)$m->format('t')))->format('Y-m-d');
        if ($d > $to) break;
        if ($d >= $from) $out[] = $d;
    }
    return $out;
}

function days_between(string $from, string $to): int
{
    return (int)(new DateTimeImmutable($from))->diff(new DateTimeImmutable($to))->format('%r%a');
}

/**
 * Due dates from $from to $to across all active payments, oldest first:
 * [payment, due, days (from today, negative = overdue), paid (bool), reminded (bool)].
 */
function pay_schedule(string $from, string $to, ?string $today = null): array
{
    $today ??= today();
    $paid = $sent = [];
    foreach (all('SELECT payment_id, due FROM payment_done WHERE due BETWEEN ? AND ?', [$from, $to]) as $r) $paid[$r['payment_id'] . '|' . $r['due']] = true;
    foreach (all('SELECT payment_id, due FROM reminder_log WHERE due BETWEEN ? AND ?', [$from, $to]) as $r) $sent[$r['payment_id'] . '|' . $r['due']] = true;
    $out = [];
    foreach (all('SELECT p.*, l.lender FROM payments p LEFT JOIN loans l ON l.id = p.loan_id WHERE p.active = 1') as $p) {
        foreach (pay_occurrences($p, $from, $to) as $d) {
            $k = $p['id'] . '|' . $d;
            $out[] = ['payment' => $p, 'due' => $d, 'days' => days_between($today, $d), 'paid' => isset($paid[$k]), 'reminded' => isset($sent[$k])];
        }
    }
    usort($out, fn($a, $b) => [$a['due'], $a['payment']['title']] <=> [$b['due'], $b['payment']['title']]);
    return $out;
}

/** Unpaid due dates from OVERDUE_LOOKBACK_DAYS ago up to $days ahead. */
function pay_open(int $days, ?string $today = null): array
{
    $today ??= today();
    $from = date('Y-m-d', strtotime("$today -" . OVERDUE_LOOKBACK_DAYS . ' days'));
    return array_values(array_filter(pay_schedule($from, date('Y-m-d', strtotime("$today +$days days")), $today), fn($o) => !$o['paid']));
}

/** Due dates that need a reminder today: unpaid, not yet reminded, within the payment's reminder window, not past. */
function reminders_due(?string $today = null): array
{
    $today ??= today();
    return array_values(array_filter(pay_open(60, $today),
        fn($o) => !$o['reminded'] && $o['days'] >= 0 && $o['days'] <= (int)$o['payment']['remind_days']));
}

function reminder_email(array $items): array
{
    $line = fn($o) => '• ' . $o['payment']['title'] . ($o['payment']['amount'] !== null ? ' — ' . money((float)$o['payment']['amount']) : '')
        . ' — due ' . date('D j M Y', strtotime($o['due'])) . ' (' . ($o['days'] === 0 ? 'today' : 'in ' . $o['days'] . ' day' . ($o['days'] === 1 ? '' : 's')) . ')'
        . ($o['payment']['note'] !== '' ? "\n  " . $o['payment']['note'] : '');
    $first = $items[0];
    $subject = count($items) === 1
        ? 'Payment reminder: ' . $first['payment']['title'] . ' due ' . date('j M', strtotime($first['due']))
        : count($items) . ' payments due soon (first on ' . date('j M', strtotime($first['due'])) . ')';
    $url = (string)setting('app_url', '');
    $body = "Coming up:\n\n" . implode("\n", array_map($line, $items)) . "\n\n"
        . ($url !== '' ? "Mark them paid in Money → Payments due: {$url}?p=money#upcoming\n\n" : '')
        . "— Steady Ground\n";
    return [$subject, $body];
}

/** Sends one email for everything due for a reminder and records it, so nothing is sent twice. */
function send_due_reminders(?string $today = null): int
{
    $items = reminders_due($today);
    if (!$items) return 0;
    [$subject, $body] = reminder_email($items);
    send_mail((string)setting('remind_to', ''), $subject, $body);
    foreach ($items as $o) q('INSERT IGNORE INTO reminder_log(payment_id, due, sent_at) VALUES (?, ?, NOW())', [$o['payment']['id'], $o['due']]);
    return count($items);
}

/** Called on page loads: at most once a day, send due reminders if email is set up. Never breaks the page. */
function maybe_send_reminders(): void
{
    if (setting('reminders_checked') === today() || !smtp_ready() || time() < (int)setting('reminders_retry_at', 0)) return;
    set_setting('reminders_checked', today());
    try {
        send_due_reminders();
        set_setting('reminders_error', '');
    } catch (Throwable $e) {
        set_setting('reminders_error', date('j M H:i') . ': ' . $e->getMessage());
        set_setting('reminders_checked', '');                      // not done today…
        set_setting('reminders_retry_at', (string)(time() + 3600)); // …but don't slow every page: retry in an hour
    }
}
