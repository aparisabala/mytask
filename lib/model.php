<?php
declare(strict_types=1);

/* ---------- Simulator (pure functions, ported from the JS version) ---------- */

/**
 * Planned income for month $m. $base = ['sure' => [36 amounts], 'future' => [36 amounts]] (index 0 = month 1):
 * fixed and extra income are 'sure', expected future income is 'future'.
 * Slow: future income arrives 2 months late and 25% lower. Strong: future income 20% higher. Base: as planned.
 */
function income_for(array $base, string $scenario, int $m): float
{
    $sure = $base['sure'][$m - 1];
    if ($scenario === 'strong') return $sure + $base['future'][$m - 1] * 1.2;
    if ($scenario === 'cons') return $sure + ($m > 2 ? $base['future'][$m - 3] * 0.75 : 0.0);
    return $sure + $base['future'][$m - 1];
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
        $rate = ($p['neg'] && $m >= $p['negM']) ? min($p['rate'], $p['rate2']) : $p['rate']; // a negotiated rate never raises it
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
        if ($five === null && $r['inc'] >= usd(5000)) $five = $m; // the plan's $5,000 goal
        $peak = max($peak, $r['debt']);
        $prev = $r['debt'];
    }
    $last = $res['rows'][36];
    return ['free' => $free, 'turn' => $turn, 'five' => $five, 'peak' => $peak,
        'interest' => $res['total_int'], 'saved' => $last['save'] + $last['buf']];
}

/* ---------- Income plan: fixed (every month), extra (one month), future (expected, from a later month) ---------- */

const INCOME_KINDS = ['fixed' => 'Fixed', 'extra' => 'Extra', 'future' => 'Future'];

/** Plan month (1–36) of a 'YYYY-MM' month. */
function plan_month_of_ym(string $ym): int { return month_of_date($ym . '-01'); }

/** Per plan month: fixed, extra, future and total planned income. Nothing planned means zero. */
function income_plan_months(): array
{
    $out = [];
    for ($m = 1; $m <= 36; $m++) $out[$m] = ['fixed' => 0.0, 'extra' => 0.0, 'future' => 0.0, 'total' => 0.0];
    foreach (all('SELECT * FROM income_plan') as $r) {
        $from = max(1, plan_month_of_ym($r['from_month']));
        $to = $r['kind'] === 'extra' ? plan_month_of_ym($r['from_month']) : ($r['to_month'] ? plan_month_of_ym($r['to_month']) : 36);
        for ($m = $from; $m <= min(36, $to); $m++) {
            $out[$m][$r['kind']] += (float)$r['amount'];
            $out[$m]['total'] += (float)$r['amount'];
        }
    }
    return $out;
}

/** The model's income input: sure (fixed + extra) and future, per month, index 0 = month 1. */
function base_incomes(): array
{
    $sure = $future = [];
    $back = lend_returns_by_month(); // money you lent, expected back
    foreach (income_plan_months() as $m => $r) { $sure[] = $r['fixed'] + $r['extra']; $future[] = $r['future'] + $back[$m]; }
    return ['sure' => $sure, 'future' => $future];
}

/** Planned income for one plan month (base scenario). */
function planned_income(int $m): float { return income_plan_months()[max(1, min(36, $m))]['total']; }

/**
 * The debt the plan model starts from, taken from the Debt sheet: each debt's balance on the eve of the plan
 * (or today, before the plan starts; or its starting amount, for a debt that began later), and the rate
 * averaged over those balances. No debts entered means zero debt.
 */
function plan_debt(): array
{
    $eve = month_start(1)->modify('-1 day')->format('Y-m-d');
    $asOf = min(today(), $eve);
    $total = 0.0; $weighted = 0.0;
    foreach (all('SELECT id, rate, opened FROM loans') as $l) {
        $b = max(0.0, loan_balance((int)$l['id'], max($asOf, $l['opened'])));
        $total += $b; $weighted += $b * $l['rate'];
    }
    return ['debt' => $total, 'rate' => $total > 0 ? $weighted / $total : 0.0];
}

function sim_params(): array
{
    $d = plan_debt();
    return [
        'debt' => $d['debt'], 'rate' => $d['rate'],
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

/** One loan's balance at the end of a day: starting amount + additions − principal paid. */
function loan_balance(int $id, string $asOf): float
{
    return (float)val("SELECT l.principal
        + COALESCE((SELECT SUM(amount) FROM loan_moves WHERE loan_id = l.id AND kind = 'charge' AND d <= :d), 0)
        - COALESCE((SELECT SUM(amount - interest) FROM loan_moves WHERE loan_id = l.id AND kind = 'payment' AND d <= :d), 0)
        FROM loans l WHERE l.id = :id", ['d' => $asOf, 'id' => $id]);
}

/** Interest due this month on a loan, and how much of it has been paid so far. */
function interest_this_month(array $loan): array
{
    $first = date('Y-m-01');
    $due = round(max(0, loan_balance((int)$loan['id'], date('Y-m-d', strtotime("$first -1 day")))) * $loan['rate'] / 100, 2);
    $paid = (float)(val("SELECT SUM(interest) FROM loan_moves WHERE loan_id = ? AND kind = 'payment' AND d >= ?", [$loan['id'], $first]) ?? 0);
    return [$due, $paid];
}

/**
 * For loans marked "compounds": at the end of each finished calendar month, the interest due on the balance
 * at the start of that month, minus the interest part of payments made during it, is added to the balance
 * as an automatic record dated the month's last day. Interest starts with the first full month after "owed as of".
 * Months already charged are kept (a later rate change doesn't rewrite them); pass $from (a date) to
 * recalculate that month and every later one, e.g. after a payment for that month is recorded or deleted.
 * $until defaults to the last day of last month. Returns how many records were added.
 */
function apply_interest(?int $loanId = null, ?string $from = null, ?string $until = null): int
{
    $until ??= date('Y-m-d', strtotime(date('Y-m-01') . ' -1 day'));
    $sql = 'SELECT * FROM loans WHERE compounds = 1' . ($loanId ? ' AND id = ?' : '');
    $added = 0;
    foreach (all($sql, $loanId ? [$loanId] : []) as $l) {
        $id = (int)$l['id'];
        if ($from !== null) q('DELETE FROM loan_moves WHERE loan_id = ? AND auto = 1 AND d >= ?', [$id, date('Y-m-t', strtotime($from))]);
        $done = array_flip(array_column(all('SELECT d FROM loan_moves WHERE loan_id = ? AND auto = 1', [$id]), 'd'));
        $opened = new DateTimeImmutable($l['opened']);
        $m = $opened->format('j') === '1' ? $opened : $opened->modify('first day of next month');
        for (; $m->format('Y-m-t') <= $until; $m = $m->modify('first day of next month')) {
            $end = $m->format('Y-m-t');
            if (isset($done[$end])) continue;
            $due = round(max(0, loan_balance($id, $m->modify('-1 day')->format('Y-m-d'))) * $l['rate'] / 100, 2);
            $paid = (float)(val("SELECT SUM(interest) FROM loan_moves WHERE loan_id = ? AND kind = 'payment' AND d BETWEEN ? AND ?", [$id, $m->format('Y-m-d'), $end]) ?? 0);
            $unpaid = round($due - $paid, 2);
            if ($unpaid < 0.01) continue;
            q("INSERT INTO loan_moves(loan_id, d, kind, amount, note, auto) VALUES (?, ?, 'charge', ?, ?, 1)",
                [$id, $end, $unpaid, 'Unpaid interest for ' . $m->format('M Y')]);
            $added++;
        }
    }
    return $added;
}

/** Total owed on a date, from the Debt sheet. Zero when no debts are entered. */
function total_debt(?string $asOf = null): float
{
    $t = 0.0;
    foreach (loans_with_balance($asOf) as $l) $t += max(0, (float)$l['balance']);
    return $t;
}

/**
 * Debt sheet for one plan year (1–3): per loan and month, money paid, interest, amounts added,
 * and the balance at month end (to today for the current month; none for future months).
 * Records dated before the plan start count in month 1, as everywhere else.
 */
function debt_sheet(int $year): array
{
    $first = ($year - 1) * 12 + 1;
    $months = range($first, $first + 11);
    $loans = all('SELECT * FROM loans ORDER BY rate DESC, id');
    $flow = [];
    foreach (all('SELECT loan_id, d, kind, amount, interest FROM loan_moves') as $r) {
        $m = max(1, month_of_date($r['d']));
        if ($m < $first || $m > $first + 11) continue;
        $f = $flow[$r['loan_id']][$m] ?? ['paid' => 0.0, 'interest' => 0.0, 'added' => 0.0];
        if ($r['kind'] === 'payment') { $f['paid'] += $r['amount']; $f['interest'] += $r['interest']; }
        else $f['added'] += $r['amount'];
        $flow[$r['loan_id']][$m] = $f;
    }
    $bal = [];
    foreach ($months as $m) {
        if ($m > 1 && month_start($m)->format('Y-m-d') > today()) break;
        foreach (loans_with_balance(min(month_end($m)->format('Y-m-d'), today())) as $l) $bal[$l['id']][$m] = max(0.0, (float)$l['balance']);
    }
    return compact('months', 'loans', 'flow', 'bal');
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
        $lab = money_short($v);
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
