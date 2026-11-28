<?php

/*
 * Global helpers for the site app (services and Blade views under site/): money in taka, the plan calendar,
 * the signed-in user's settings. Loaded by composer.json (autoload.files).
 */

use App\Services\Site\Settings;
use App\Support\Site\Owner;
use Illuminate\Support\HtmlString;

const CUR = '৳';

/* ---- the brand (config/site.php → brand) ---- */

/** The product's name ("Anchor Plan"), or another brand value: brand('tagline'), brand('domain'). */
function brand(string $key = 'name'): string
{
    return (string) config('site.brand.'.$key, '');
}

/* ---- whose data ---- */

/** Id of the user whose data the site app is showing (the signed-in user). */
function uid(): int
{
    return Owner::id();
}

/* ---- settings ---- */

function setting(string $k, $default = null)
{
    return Settings::get($k, $default);
}

function set_setting(string $k, string $v): void
{
    Settings::set($k, $v);
}

/* ---- money: everything is shown and entered in taka ---- */

/** Bangladeshi digit grouping: 1234567 → 12,34,567. */
function group_bd(int $n): string
{
    $s = (string) abs($n);
    if (strlen($s) > 3) {
        $s = preg_replace('/\B(?=(\d{2})+(?!\d))/', ',', substr($s, 0, -3)).','.substr($s, -3);
    }

    return $s;
}

function money(?float $n, bool $sign = false): string
{
    if ($n === null) {
        return '—';
    }
    $r = (int) round($n);
    $prefix = $r < 0 ? '−'.CUR : ($sign && $r > 0 ? '+'.CUR : CUR);

    return $prefix.group_bd($r);
}

/** Short form for chart axes: ৳500, ৳25k, ৳12.5L (lakh), ৳1.2Cr (crore). */
function money_short(float $v): string
{
    $f = fn (float $x) => rtrim(rtrim(number_format($x, 1), '0'), '.');
    if ($v >= 1e7) {
        return CUR.$f($v / 1e7).'Cr';
    }
    if ($v >= 1e5) {
        return CUR.$f($v / 1e5).'L';
    }
    if ($v >= 1e3) {
        return CUR.$f($v / 1e3).'k';
    }

    return CUR.(int) $v;
}

/** A rate like 3.50 shown as "3.5%". */
function rate_pct($r): string
{
    return rtrim(rtrim(number_format((float) $r, 2), '0'), '.').'%';
}

/** Taka per US dollar, set on the Settings page. The built-in plan is written in dollars. */
function usd_rate(): float
{
    return max(0.01, (float) setting('usd_rate', config('steady.usd_rate_default')));
}

function usd(float $dollars): float
{
    return $dollars * usd_rate();
}

/** Plan text (tasks, milestones, phases) mentions dollar amounts like "$5,000" or "~$12k": show them in taka, rounded to ৳100. */
function fx(string $s): string
{
    return preg_replace_callback('/\$(\d[\d,]*(?:\.\d+)?)(k\b)?/i', function (array $m): string {
        $v = (float) str_replace(',', '', $m[1]) * (empty($m[2]) ? 1 : 1000);

        return money(round(usd($v), -2));
    }, $s);
}

/* ---- plan calendar: plan month m (1..36) <-> real dates ---- */

function today_ymd(): string
{
    return date('Y-m-d');
}

function plan_start(): DateTimeImmutable
{
    $s = (string) setting('start', '2027-01');
    if (! preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $s)) {
        $s = '2027-01';
    }

    return new DateTimeImmutable($s.'-01');
}

function month_start(int $m): DateTimeImmutable
{
    return plan_start()->modify('+'.($m - 1).' months');
}

function month_end(int $m): DateTimeImmutable
{
    return month_start($m)->modify('last day of this month');
}

function month_range(int $m): array
{
    return [month_start($m)->format('Y-m-d'), month_end($m)->format('Y-m-d')];
}

/** Date range for actual data. Month 1 also includes anything recorded before the plan started. */
function data_range(int $m): array
{
    [$a, $b] = month_range($m);

    return [$m === 1 ? '0001-01-01' : $a, $b];
}

function month_label(int $m): string
{
    return month_start($m)->format('M Y');
}

function month_of_date(string $d): int
{
    $s = plan_start();
    $x = new DateTimeImmutable($d);

    return ((int) $x->format('Y') - (int) $s->format('Y')) * 12 + ((int) $x->format('n') - (int) $s->format('n')) + 1;
}

function current_month(): int
{
    return max(1, min(36, month_of_date(today_ymd())));
}

function days_between(string $from, string $to): int
{
    return (int) (new DateTimeImmutable($from))->diff(new DateTimeImmutable($to))->format('%r%a');
}

/** 'Ymd' of the Monday of this week. */
function monday_this_week(): string
{
    return date('Y-m-d', strtotime('monday this week'));
}

/* ---- rendering ---- */

/** <option> tags for a select. With $assoc, the array keys are the values. */
function select_options(array $items, $selected, bool $assoc = false): HtmlString
{
    $o = '';
    foreach ($items as $k => $v) {
        $val = $assoc ? $k : $v;
        $o .= '<option value="'.e($val).'"'.((string) $val === (string) $selected ? ' selected' : '').'>'.e($v).'</option>';
    }

    return new HtmlString($o);
}

/** "1 day" / "3 days". */
function plural_days(int $n): string
{
    return $n.' day'.($n === 1 ? '' : 's');
}
