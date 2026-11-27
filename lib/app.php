<?php
declare(strict_types=1);

date_default_timezone_set('Asia/Dhaka');
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/model.php';
require_once __DIR__ . '/ui.php';

const INCOME_CATS = ['Main contract', 'Freelance', 'SaaS', 'YouTube', 'Temporary job', 'Other income'];
const EXPENSE_CATS = ['Family', 'Personal', 'Tools & internet', 'Health', 'Other expense'];
const JOB_STATUSES = ['applied' => 'Applied', 'interview' => 'Interview', 'offer' => 'Offer', 'hired' => 'Hired', 'rejected' => 'Rejected', 'no_reply' => 'No reply'];
const JOB_CHANNELS = ['LinkedIn', 'Wellfound', 'We Work Remotely', 'Remote OK', 'Arc.dev', 'Upwork', 'Referral', 'Direct email', 'Local company', 'Other'];
const SCENARIOS = ['cons' => 'Slow', 'base' => 'Base', 'strong' => 'Strong'];
const SCENARIO_NOTES = [
    'cons' => 'Slow: everything takes about 2 months longer and lands 25% lower. Plan for this one emotionally.',
    'base' => 'Base: a steady contract by month 4–6, normal raises and a small second stream in year 3.',
    'strong' => "Strong: a well-paid contract lands early. Nice if it happens, but don't count on it.",
];

function h($s): string { return htmlspecialchars((string)$s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }

function money(?float $n, bool $sign = false): string
{
    if ($n === null) return '—';
    $r = (int)round($n);
    $prefix = $r < 0 ? '−$' : ($sign && $r > 0 ? '+$' : '$');
    return $prefix . number_format(abs($r));
}

function settings_all(bool $fresh = false): array
{
    static $cache = null;
    if ($cache === null || $fresh) $cache = array_column(all('SELECT k, v FROM settings'), 'v', 'k');
    return $cache;
}
function setting(string $k, $default = null) { return settings_all()[$k] ?? $default; }
function set_setting(string $k, string $v): void
{
    q('INSERT INTO settings(k, v) VALUES (?, ?) ON CONFLICT(k) DO UPDATE SET v = excluded.v', [$k, $v]);
    settings_all(true);
}

// ---- plan calendar: plan month m (1..36) <-> real dates ----
function plan_start(): DateTimeImmutable
{
    $s = (string)setting('start', '2026-12');
    if (!preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $s)) $s = '2026-12';
    return new DateTimeImmutable($s . '-01');
}
function month_start(int $m): DateTimeImmutable { return plan_start()->modify('+' . ($m - 1) . ' months'); }
function month_end(int $m): DateTimeImmutable { return month_start($m)->modify('last day of this month'); }
function month_range(int $m): array { return [month_start($m)->format('Y-m-d'), month_end($m)->format('Y-m-d')]; }
/** Date range for actual data. Month 1 also includes anything recorded before the plan started. */
function data_range(int $m): array { [$a, $b] = month_range($m); return [$m === 1 ? '0001-01-01' : $a, $b]; }
function month_label(int $m): string { return month_start($m)->format('M Y'); }
function month_of_date(string $d): int
{
    $s = plan_start();
    $x = new DateTimeImmutable($d);
    return ((int)$x->format('Y') - (int)$s->format('Y')) * 12 + ((int)$x->format('n') - (int)$s->format('n')) + 1;
}
function today(): string { return date('Y-m-d'); }
function current_month(): int { return max(1, min(36, month_of_date(today()))); }

// ---- request helpers ----
function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(16));
    return $_SESSION['csrf'];
}
function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . h(csrf_token()) . '">'
        . '<input type="hidden" name="back" value="' . h(back_url()) . '">';
}
function back_url(): string { return '?' . http_build_query($_GET); }
function flash(?string $msg = null, string $kind = 'ok'): ?array
{
    if ($msg !== null) { $_SESSION['flash'] = [$msg, $kind]; return null; }
    $f = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $f;
}
