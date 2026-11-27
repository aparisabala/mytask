<?php
declare(strict_types=1);
/*
 * Sends due payment reminders by email. Schedule daily (tools\send-reminders.bat in Windows Task Scheduler).
 * Safe to run any number of times: each due date is reminded once.
 */
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; } // command line only
require __DIR__ . '/../lib/app.php';

if (!smtp_ready()) { echo "Email is not set up (Settings > Email reminders). Nothing sent.\n"; exit(0); }
try {
    $n = send_due_reminders();
    set_setting('reminders_checked', today());
    set_setting('reminders_error', '');
    echo date('Y-m-d H:i') . ': ' . ($n ? "reminder sent for $n payment(s)" : 'nothing due') . "\n";
} catch (Throwable $e) {
    set_setting('reminders_error', date('j M H:i') . ': ' . $e->getMessage());
    fwrite(STDERR, 'Failed: ' . $e->getMessage() . "\n");
    exit(1);
}
