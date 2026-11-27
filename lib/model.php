<?php
declare(strict_types=1);

/* ---------- Simulator (pure functions, ported from the JS version) ---------- */

function income_for(array $base, string $scenario, int $m): float
{
    $floor = $base[0];
    $b = $base[$m - 1];
    if ($scenario === 'strong') return round($floor + ($b - $floor) * 1.2);
    if ($scenario === 'cons') return $m <= 2 ? $floor : round($floor + ($base[$m - 3] - $floor) * 0.75);
    return $b;
}

/**
 * $p: debt, rate, family, personal, neg (bool), rate2, negM   (rates are % per month)
 * $rules: buffer_share, allowance_share, allowance_threshold
 * Each month: living costs (incl. peace allowance) -> buffer until one month of costs -> debt. Afterwards: savings.
 */
function simulate(array $p, array $base, string $scenario, array $rules): array
{
    $debt = (float)$p['debt']; $buf = 0.0; $saved = 0.0; $totalInt = 0.0;
    $bufTarget = $p['family'] + $p['personal'];
    $rows = [];
    for ($m = 1; $m <= 36; $m++) {
        $inc = income_for($base, $scenario, $m);
        $allowance = max(0, ($inc - $rules['allowance_threshold']) * $rules['allowance_share']);
        $exp = $p['family'] + $p['personal'] + $allowance;
        $rate = ($p['neg'] && $m >= $p['negM']) ? $p['rate2'] : $p['rate'];
        $surplus = $inc - $exp;
        $interest = $toDebt = $toBuf = $toSave = 0.0;
        if ($debt > 0) {
            $interest = $debt * $rate / 100;
            if ($surplus > 0 && $buf < $bufTarget) $toBuf = min($surplus * $rules['buffer_share'], $bufTarget - $buf);
            $toDebt = $surplus - $toBuf;
            $debt = $debt + $interest - $toDebt;
            if ($debt < 0) { $toSave = -$debt; $toDebt += $debt; $debt = 0.0; }
        } else {
            $toSave = max(0, $surplus);
        }
        $buf += $toBuf; $saved += $toSave; $totalInt += $interest;
        $rows[$m] = compact('m', 'inc', 'exp', 'interest', 'toDebt', 'debt', 'buf') + ['save' => $saved];
    }
    return ['rows' => $rows, 'total_int' => $totalInt];
}

function summarize(array $p, array $res): array
{
    $free = $turn = $five = null;
    $prev = (float)$p['debt']; $peak = $prev;
    foreach ($res['rows'] as $m => $r) {
        if ($free === null && $r['debt'] <= 0) $free = $m;
        if ($turn === null && $r['debt'] < $prev) $turn = $m;
        if ($five === null && $r['inc'] >= 5000) $five = $m;
        $peak = max($peak, $r['debt']);
        $prev = $r['debt'];
    }
    $last = $res['rows'][36];
    return ['free' => $free, 'turn' => $turn, 'five' => $five, 'peak' => $peak,
        'interest' => $res['total_int'], 'saved' => $last['save'] + $last['buf']];
}

function base_incomes(): array
{
    return array_map('floatval', array_column(all('SELECT base_income FROM months ORDER BY m'), 'base_income'));
}

function sim_params(): array
{
    return [
        'debt' => (float)setting('sim_debt', 17000), 'rate' => (float)setting('rate', 3.5),
        'family' => (float)setting('family', 350), 'personal' => (float)setting('personal', 80),
        'neg' => setting('negotiate', '1') === '1', 'rate2' => (float)setting('rate2', 2.5),
        'negM' => max(1, min(36, (int)setting('neg_month', 3))),
    ];
}
function sim_rules(): array
{
    return ['buffer_share' => (float)setting('buffer_share', .2), 'allowance_share' => (float)setting('allowance_share', .1),
        'allowance_threshold' => (float)setting('allowance_threshold', 1000)];
}
function run_sim(?string $scenario = null): array
{
    $p = sim_params();
    $res = simulate($p, base_incomes(), $scenario ?? (string)setting('scenario', 'base'), sim_rules());
    return [$p, $res, summarize($p, $res)];
}

/* ---------- Plan ---------- */

function phases(): array { return all('SELECT * FROM phases ORDER BY id'); }
function phase_of(int $m): array { return one('SELECT * FROM phases WHERE ? BETWEEN from_m AND to_m', [$m]); }
function task_counts(): array
{
    $out = [];
    foreach (all('SELECT m, COUNT(*) n, SUM(done) d FROM tasks GROUP BY m') as $r) $out[(int)$r['m']] = [(int)$r['n'], (int)$r['d']];
    return $out;
}

/* ---------- Loans ---------- */

function loans_with_balance(?string $asOf = null): array
{
    return all("SELECT l.*, l.principal
        + COALESCE((SELECT SUM(amount) FROM loan_moves WHERE loan_id = l.id AND kind = 'charge' AND d <= :d), 0)
        - COALESCE((SELECT SUM(amount - interest) FROM loan_moves WHERE loan_id = l.id AND kind = 'payment' AND d <= :d), 0) AS balance
        FROM loans l WHERE l.opened <= :d ORDER BY l.rate DESC, balance DESC", ['d' => $asOf ?? today()]);
}

/** Total owed on a date, or null when no loans have been entered yet. */
function total_debt(?string $asOf = null): ?float
{
    if ((int)val('SELECT COUNT(*) FROM loans') === 0) return null;
    $t = 0.0;
    foreach (loans_with_balance($asOf) as $l) $t += max(0, (float)$l['balance']);
    return $t;
}

/* ---------- Actuals and reports ---------- */

function month_actuals(int $m): array
{
    [$a, $b] = data_range($m);
    $sum = fn(string $sql) => (float)(val($sql, [$a, $b]) ?? 0);
    $income = $sum("SELECT SUM(amount) FROM entries WHERE kind = 'income' AND d BETWEEN ? AND ?");
    $expense = $sum("SELECT SUM(amount) FROM entries WHERE kind = 'expense' AND d BETWEEN ? AND ?");
    $paid = $sum("SELECT SUM(amount) FROM loan_moves WHERE kind = 'payment' AND d BETWEEN ? AND ?");
    $interest = $sum("SELECT SUM(interest) FROM loan_moves WHERE kind = 'payment' AND d BETWEEN ? AND ?");
    $started = month_start($m)->format('Y-m-d') <= today() || $m === 1;
    $debt = $started ? total_debt(min($b, today())) : null;
    return compact('income', 'expense', 'paid', 'interest', 'debt') + ['principal' => $paid - $interest, 'net' => $income - $expense - $paid, 'started' => $started];
}

function category_totals(string $kind, string $from, string $to): array
{
    return all('SELECT category, SUM(amount) AS total FROM entries WHERE kind = ? AND d BETWEEN ? AND ? GROUP BY category ORDER BY total DESC', [$kind, $from, $to]);
}

/* ---------- SVG chart (server-rendered, theme tokens only) ---------- */

function nice_step(float $max): float
{
    $raw = $max / 5;
    $mag = 10 ** floor(log10(max($raw, 1)));
    foreach ([1, 2, 2.5, 5, 10] as $f) if ($raw <= $f * $mag) return $f * $mag;
    return 10 * $mag;
}

/**
 * $series: [['name','color','type'=>'line'|'bar','dash'=>bool,'data'=>[m => ?float]]], months 1..$n
 * $opt: ref => [value, label], label => aria label
 */
function svg_chart(array $series, int $n, array $opt = []): string
{
    $W = 720; $H = 260; $L = 52; $R = 12; $T = 12; $B = 28;
    $max = $opt['ref'][0] ?? 0;
    foreach ($series as $s) foreach ($s['data'] as $v) if ($v !== null) $max = max($max, $v);
    if ($max <= 0) $max = 1000;
    $step = nice_step($max);
    $top = ceil($max / $step) * $step;
    $bw = ($W - $L - $R) / $n;
    $x = fn($m) => $L + ($m - 0.5) * $bw;
    $y = fn($v) => $T + (1 - $v / $top) * ($H - $T - $B);
    $o = '';
    for ($v = 0; $v <= $top + 1e-9; $v += $step) {
        $yy = round($y($v), 1);
        $lab = $v >= 1000 ? '$' . rtrim(rtrim(number_format($v / 1000, 1), '0'), '.') . 'k' : '$' . (int)$v;
        $o .= "<line x1='$L' x2='" . ($W - $R) . "' y1='$yy' y2='$yy' class='grid'/><text x='" . ($L - 6) . "' y='" . ($yy + 4) . "' text-anchor='end'>$lab</text>";
    }
    $every = $n <= 12 ? 1 : 6;
    for ($m = 1; $m <= $n; $m++) {
        if ($m === 1 || $m % $every === 0) $o .= "<text x='" . round($x($m), 1) . "' y='" . ($H - 8) . "' text-anchor='middle'>M$m</text>";
    }
    if (isset($opt['ref'])) {
        $yy = round($y($opt['ref'][0]), 1);
        $o .= "<line x1='$L' x2='" . ($W - $R) . "' y1='$yy' y2='$yy' class='ref'/>";
    }
    $bars = array_values(array_filter($series, fn($s) => ($s['type'] ?? 'line') === 'bar'));
    $k = count($bars);
    foreach ($bars as $bi => $s) {
        $w = min(($bw * 0.72 - ($k - 1) * 2) / max($k, 1), 22);
        foreach ($s['data'] as $m => $v) {
            if ($v === null || $v <= 0) continue;
            $x0 = $x($m) - ($k * $w + ($k - 1) * 2) / 2 + $bi * ($w + 2);
            $y0 = $y(0); $y1 = $y($v); $r = min(4, $w / 2, $y0 - $y1);
            $o .= sprintf("<path d='M%.1f %.1f V%.1f Q%.1f %.1f %.1f %.1f H%.1f Q%.1f %.1f %.1f %.1f V%.1f Z' fill='%s'/>",
                $x0, $y0, $y1 + $r, $x0, $y1, $x0 + $r, $y1, $x0 + $w - $r, $x0 + $w, $y1, $x0 + $w, $y1 + $r, $y0, $s['color']);
        }
    }
    foreach ($series as $s) {
        if (($s['type'] ?? 'line') !== 'line') continue;
        $d = ''; $pen = false;
        foreach ($s['data'] as $m => $v) {
            if ($v === null) { $pen = false; continue; }
            $d .= ($pen ? 'L' : 'M') . round($x($m), 1) . ' ' . round($y($v), 1) . ' ';
            $pen = true;
        }
        $dash = !empty($s['dash']) ? " stroke-dasharray='6 4'" : '';
        $o .= "<path d='" . trim($d) . "' fill='none' stroke='{$s['color']}' stroke-width='2' stroke-linejoin='round'$dash/>";
        if (!empty($s['dots'])) foreach ($s['data'] as $m => $v) if ($v !== null)
            $o .= "<circle cx='" . round($x($m), 1) . "' cy='" . round($y($v), 1) . "' r='4' fill='{$s['color']}' class='dot'/>";
    }
    // hover: one hit area per month with a native tooltip listing every series
    for ($m = 1; $m <= $n; $m++) {
        $lines = ['Month ' . $m . ' · ' . month_label($m)];
        foreach ($series as $s) if (array_key_exists($m, $s['data']) && $s['data'][$m] !== null) $lines[] = $s['name'] . ': ' . money($s['data'][$m]);
        $o .= "<rect class='hit' x='" . round($L + ($m - 1) * $bw, 1) . "' y='$T' width='" . round($bw, 1) . "' height='" . ($H - $T - $B) . "'><title>" . h(implode("\n", $lines)) . "</title></rect>";
    }
    $legend = '';
    foreach ($series as $s) {
        $cls = ($s['type'] ?? 'line') === 'bar' ? 'sw bar' : 'sw' . (!empty($s['dash']) ? ' dash' : '');
        $legend .= "<span><i class='$cls' style='--c:{$s['color']}'></i>" . h($s['name']) . '</span>';
    }
    if (isset($opt['ref'])) $legend .= "<span><i class='sw ref'></i>" . h($opt['ref'][1]) . '</span>';
    return "<div class='legend'>$legend</div><svg class='chart' viewBox='0 0 $W $H' role='img' aria-label='" . h($opt['label'] ?? 'Chart') . "'>$o</svg>";
}
