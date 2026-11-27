<?php
declare(strict_types=1);

date_default_timezone_set('Asia/Dhaka');
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/model.php';
require_once __DIR__ . '/ui.php';
require_once __DIR__ . '/learn.php';
require_once __DIR__ . '/mail.php';
require_once __DIR__ . '/payments.php';
require_once __DIR__ . '/accounts.php';
require_once __DIR__ . '/lending.php';

const INCOME_CATS = ['Main contract', 'Freelance', 'SaaS', 'YouTube', 'Temporary job', 'Money returned to me', 'Other income'];
const EXPENSE_CATS = ['Family', 'Personal', 'Tools & internet', 'Health', 'Other expense'];
const JOB_STATUSES = ['applied' => 'Applied', 'interview' => 'Interview', 'offer' => 'Offer', 'hired' => 'Hired', 'rejected' => 'Rejected', 'no_reply' => 'No reply'];
const JOB_CHANNELS = ['LinkedIn', 'Wellfound', 'We Work Remotely', 'Remote OK', 'Arc.dev', 'Upwork', 'Referral', 'Direct email', 'Local company', 'Other'];
const USD_RATE_DEFAULT = 122; // taka per dollar until changed in Settings
const SCENARIOS =['cons' => 'Slow', 'base' => 'Base', 'strong' => 'Strong'];
const SCENARIO_NOTES = [
    'cons' => 'Slow: your future income arrives 2 months late and 25% lower. Fixed and extra income as planned. Plan for this one emotionally.',
    'base' => 'Base: your income plan exactly as entered.',
    'strong' => "Strong: your future income comes in 20% higher. Nice if it happens, but don't count on it.",
];

function h($s): string { return htmlspecialchars((string)$s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }

/* ---- money: everything is shown and entered in taka ---- */
const CUR = '৳';

/** Bangladeshi digit grouping: 1234567 → 12,34,567. */
function group_bd(int $n): string
{
    $s = (string)abs($n);
    if (strlen($s) > 3) $s = preg_replace('/\B(?=(\d{2})+(?!\d))/', ',', substr($s, 0, -3)) . ',' . substr($s, -3);
    return $s;
}

function money(?float $n, bool $sign = false): string
{
    if ($n === null) return '—';
    $r = (int)round($n);
    $prefix = $r < 0 ? '−' . CUR : ($sign && $r > 0 ? '+' . CUR : CUR);
    return $prefix . group_bd($r);
}

/** Short form for chart axes: ৳500, ৳25k, ৳12.5L (lakh), ৳1.2Cr (crore). */
function money_short(float $v): string
{
    $f = fn(float $x) => rtrim(rtrim(number_format($x, 1), '0'), '.');
    if ($v >= 1e7) return CUR . $f($v / 1e7) . 'Cr';
    if ($v >= 1e5) return CUR . $f($v / 1e5) . 'L';
    if ($v >= 1e3) return CUR . $f($v / 1e3) . 'k';
    return CUR . (int)$v;
}

/** Taka per US dollar, set on the Settings page. The built-in plan is written in dollars. */
function usd_rate(): float { return max(0.01, (float)setting('usd_rate', USD_RATE_DEFAULT)); }
function usd(float $dollars): float { return $dollars * usd_rate(); }

/** Plan text (tasks, milestones, phases) mentions dollar amounts like "$5,000" or "~$12k": show them in taka, rounded to ৳100. */
function fx(string $s): string
{
    return preg_replace_callback('/\$(\d[\d,]*(?:\.\d+)?)(k\b)?/i', function (array $m): string {
        $v = (float)str_replace(',', '', $m[1]) * (empty($m[2]) ? 1 : 1000);
        return money(round(usd($v), -2));
    }, $s);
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
    q('INSERT INTO settings(k, v) VALUES (?, ?) ON DUPLICATE KEY UPDATE v = VALUES(v)', [$k, $v]);
    settings_all(true);
}

// ---- plan calendar: plan month m (1..36) <-> real dates ----
function plan_start(): DateTimeImmutable
{
    $s = (string)setting('start', '2027-01');
    if (!preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $s)) $s = '2027-01';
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
