<?php
declare(strict_types=1);

// With PHP's built-in server, serve only /assets as static files; everything else goes through the app.
if (PHP_SAPI === 'cli-server') {
    $path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?: '/';
    if (preg_match('#^/assets/[\w.-]+$#', $path) && is_file(__DIR__ . $path)) return false;
    if ($path !== '/' && $path !== '/index.php') { http_response_code(404); echo 'Not found'; return true; }
}

// Never show PHP errors to visitors (paths, SQL); they go to the server's error log instead.
ini_set('display_errors', '0');
ini_set('log_errors', '1');
set_exception_handler(function (Throwable $e): void {
    error_log('Steady Ground: ' . $e);
    if (!headers_sent()) { http_response_code(500); header('Content-Type: text/html; charset=utf-8'); }
    $msg = $e instanceof PDOException
        ? 'The app can’t reach its database. Check the database name, user and password in config.local.php, and that the database exists.'
        : 'Something unexpected happened. The details were written to the server’s error log.';
    echo '<!doctype html><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Something went wrong</title>'
        . '<body style="font:16px/1.5 system-ui,sans-serif;max-width:560px;margin:60px auto;padding:0 16px"><h1>Something went wrong</h1><p>' . $msg . '</p><p><a href="?">Try again</a></p>';
});

require __DIR__ . '/lib/app.php';
require __DIR__ . '/lib/actions.php';
require __DIR__ . '/lib/auth.php';
start_session();
header('X-Frame-Options: DENY');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: same-origin');

// Everything below needs a signed-in user. Without one: the sign-in page (or, with no users yet, the first-account page).
$USER = current_user();
if (!$USER) { auth_page(); exit; }
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'logout') {
    if (hash_equals(csrf_token(), (string)($_POST['csrf'] ?? ''))) logout();
    header('Location: ?', true, 303);
    exit;
}

$appUrl = (!empty($_SERVER['HTTPS']) ? 'https://' : 'http://') . ($_SERVER['HTTP_HOST'] ?? 'localhost') . rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'])), '/') . '/';
if (setting('app_url') !== $appUrl) set_setting('app_url', $appUrl);
maybe_send_reminders();
apply_interest(); // add last month's unpaid interest to loans where it adds up (no-op when already done)
if ($_SERVER['REQUEST_METHOD'] === 'POST') { handle_post(); exit; }

$page = (string)($_GET['p'] ?? 'home');
if ($page === 'export') { export_csv((string)($_GET['t'] ?? '')); exit; }
if ($page === 'backup') { send_backup(); exit; }

// Four pages (plus Settings). Each page is a few sections you jump between; adding and editing happens in pop-ups.
$PAGES = ['home' => 'Home', 'money' => 'Money', 'debts' => 'Debts', 'goals' => 'Goals', 'settings' => 'Settings'];
// Old page names (bookmarks, links in emails) open the section they became.
$MOVED = ['dashboard' => ['home', 'month'], 'overview' => ['home', 'status'], 'report' => ['home', 'progress'],
    'balances' => ['money', 'balances'], 'income' => ['money', 'plan'], 'payments' => ['money', 'upcoming'],
    'sheet' => ['debts', 'debts'], 'loans' => ['debts', 'debts'], 'simulator' => ['debts', 'debtfree'],
    'plan' => ['goals', 'plan'], 'jobs' => ['goals', 'jobs'], 'learn' => ['goals', 'learn']];
if (isset($MOVED[$page])) {
    [$to, $section] = $MOVED[$page];
    $q = array_diff_key($_GET, ['p' => 1]);
    if ($page === 'learn' && isset($q['m'])) { $q['lm'] = $q['m']; unset($q['m']); } // Learn's month is "lm" now that it shares a page with Plan
    header('Location: ?' . http_build_query(['p' => $to] + $q) . '#' . $section, true, 301);
    exit;
}
if (!isset($PAGES[$page])) { http_response_code(404); $page = 'home'; }

ob_start();
require __DIR__ . "/views/$page.php";
$content = ob_get_clean();
require __DIR__ . '/views/layout.php';
