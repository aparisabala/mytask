<?php
declare(strict_types=1);

// With PHP's built-in server, serve only /assets as static files; everything else goes through the app.
if (PHP_SAPI === 'cli-server') {
    $path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?: '/';
    if (preg_match('#^/assets/[\w.-]+$#', $path) && is_file(__DIR__ . $path)) return false;
    if ($path !== '/' && $path !== '/index.php') { http_response_code(404); echo 'Not found'; return true; }
}

require __DIR__ . '/lib/app.php';
require __DIR__ . '/lib/actions.php';
session_start();

if ($_SERVER['REQUEST_METHOD'] === 'POST') { handle_post(); exit; }

$page = (string)($_GET['p'] ?? 'dashboard');
if ($page === 'export') { export_csv((string)($_GET['t'] ?? '')); exit; }
if ($page === 'backup') { send_backup(); exit; }

$PAGES = ['dashboard' => 'Today', 'plan' => 'Plan', 'money' => 'Money', 'loans' => 'Loans', 'jobs' => 'Jobs',
    'report' => 'Report', 'simulator' => 'Simulator', 'settings' => 'Settings'];
if (!isset($PAGES[$page])) { http_response_code(404); $page = 'dashboard'; }

ob_start();
require __DIR__ . "/views/$page.php";
$content = ob_get_clean();
require __DIR__ . '/views/layout.php';
