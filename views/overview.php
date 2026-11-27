<?php
/* Overview: one verdict per area (debt, income, cash, interest, tasks, applications, check-ins), what needs attention, and the 36-month path. */
$cm = current_month();
$started = month_of_date(today()) >= 1;
$phase = phase_of($cm);
$month = one('SELECT * FROM months WHERE m = ?', [$cm]);
[$p, $res, $sum] = run_sim('base');
$act = month_actuals($cm);
[$from, $to] = data_range($cm);
$target = (float)$res['rows'][$cm]['inc'];

// Share of the current month gone (0 before the plan starts).
$ms = month_start($cm); $days = (int)$ms->format('t');
$elapsed = $started ? min(1, ((int)date('j') - 0.5) / $days) : 0.0;

$loans = loans_with_balance();
$debt = total_debt();
$interestNow = 0.0;
foreach ($loans as $l) $interestNow += max(0, (float)$l['balance']) * $l['rate'] / 100;
$model = (float)$res['rows'][$cm]['debt'];
$counts = task_counts();
[$tn, $td] = $counts[$cm] ?? [0, 0];
$overdue = (int)val('SELECT COUNT(*) FROM tasks WHERE m < ? AND done = 0', [$cm]);
$appsMonth = (int)val('SELECT COUNT(*) FROM jobs WHERE d BETWEEN ? AND ?', [$from, $to]);
$appsWeek = (int)val('SELECT COUNT(*) FROM jobs WHERE d >= ?', [date('Y-m-d', strtotime('monday this week'))]);
$live = (int)val("SELECT COUNT(*) FROM jobs WHERE status IN ('interview','offer')");
$lastReview = $cm > 1 ? one('SELECT * FROM reviews WHERE m = ?', [$cm - 1]) : null;

/* Each row: [area, status ok|warn|bad|none, headline, detail, advice when not ok, link, link text] */
$rows = [];

if (!$loans) {
    $rows[] = ['Debt', 'ok', money(0), 'No debts entered. Add one on Debts and it counts from then on.', '', '?p=debts', 'Debts'];
} else {
    $gap = $debt - $model;
    $st = $gap <= $model * 0.02 + 1 ? 'ok' : ($gap <= $model * 0.10 ? 'warn' : 'bad');
    $prevEnd = $cm > 1 ? total_debt(month_end($cm - 1)->format('Y-m-d')) : null;
    $trend = $prevEnd !== null ? ' · ' . ($debt < $prevEnd ? 'down ' : 'up ') . money(abs($debt - $prevEnd)) . ' this month' : '';
    $rows[] = ['Debt', $st, money($debt), 'Plan for end of ' . month_label($cm) . ': ' . money($model) . $trend,
        'Debt is ' . money($gap) . ' above the plan. Put any extra income toward the ' . ($loans[0]['lender'] ?? 'highest-rate') . ' loan first.', '?p=debts', 'Debts'];
}

if ($target <= 0) {
    $rows[] = ['Income', 'none', money($act['income']), 'No income planned for ' . month_label($cm) . '.',
        'Add your income plan (fixed, extra and future income) so there is a target to compare with.', '?p=money#plan', 'Income plan'];
} elseif (!$started) {
    $rows[] = ['Income', 'none', money($act['income']), 'Plan starts ' . month_label(1) . '. Target then: ' . money($target) . '/month.', '', '?p=money#plan', 'Income plan'];
} else {
    $ratio = $target > 0 ? $act['income'] / $target : 1;
    $st = $ratio >= 0.95 ? 'ok' : ($ratio >= $elapsed * 0.8 || $elapsed < 0.5 ? 'warn' : 'bad');
    $rows[] = ['Income', $st, money($act['income']), round($ratio * 100) . '% of the ' . money($target) . ' target, ' . round($elapsed * 100) . '% of the month gone',
        'Income is behind the target. Check the “If behind” advice for ' . fx($phase['name']) . ' on the Plan page.', '?p=money#month', 'Money'];
}

$rows[] = ['Left over', $act['net'] < 0 ? 'bad' : 'ok', money($act['net'], true), 'Income − living costs − loan payments this month',
    'This month costs more than it brings in. Cut a cost or move a payment date before borrowing more.', '?p=money#month', 'Money'];

if ($debt > 0) {
    $share = $target > 0 ? $interestNow / $target : 0;
    $st = $share < 0.25 ? 'ok' : ($share < 0.5 ? 'warn' : 'bad');
    $rows[] = ['Interest', $st, money($interestNow) . '/mo', round($share * 100) . '% of this month’s income target',
        'Interest eats a big share of income. Ask the highest-rate lender for a lower rate, then update it on Debts.', '?p=debts', 'Debts'];
}

if ($tn > 0) {
    $done = $td / $tn;
    $st = !$started || $done >= $elapsed - 0.15 ? 'ok' : ($done >= $elapsed - 0.4 ? 'warn' : 'bad');
    $rows[] = ['Tasks', $st, "$td / $tn", 'Done this month' . ($overdue ? " · $overdue left open from earlier months" : ''),
        'Tasks are behind the calendar. Pick the one that brings money in soonest and do it today.', '?p=goals&m=' . $cm, 'Plan'];
}

$st = $appsWeek > 0 ? 'ok' : ($appsMonth > 0 || $elapsed < 0.25 ? 'warn' : 'bad');
$rows[] = ['Applications', $st, (string)$appsMonth, "This month · $appsWeek this week" . ($live ? " · $live in interview or offer" : ''),
    'No applications this week. Send at least one today. Steady applying is what turns into income.', '?p=goals#jobs', 'Jobs'];

if ($cm > 1) {
    $rows[] = ['Check-in', $lastReview && trim((string)$lastReview['note']) !== '' ? 'ok' : 'warn',
        $lastReview && $lastReview['mood'] ? str_repeat('●', (int)$lastReview['mood']) . str_repeat('○', 5 - (int)$lastReview['mood']) : '—',
        'Review of ' . month_label($cm - 1),
        'Write a short review of last month: what worked, what didn’t, how you feel.', '?p=goals&m=' . ($cm - 1), 'Plan'];
}

// Payment dates: late or due within 3 days.
// Money you lent that should have come back by now.
foreach (lendings(true) as $l) {
    if ($l['days'] >= 0) continue;
    $rows[] = ['Lent out', 'warn', money($l['expected']), $l['borrower'] . ' · was due ' . date('j M', strtotime($l['due'])),
        $l['borrower'] . ' was due to pay back ' . money($l['expected']) . ' ' . abs($l['days']) . ' day' . (abs($l['days']) === 1 ? '' : 's') . ' ago. Follow up, or change the date so your debt-free date stays honest.',
        '?p=debts#lent', 'Lent out'];
}
foreach (pay_open(3) as $o) {
    $late = $o['days'] < 0;
    $rows[] = ['Payment', $late ? 'bad' : 'warn', $o['payment']['amount'] !== null ? money((float)$o['payment']['amount']) : '—',
        $o['payment']['title'] . ' · due ' . date('j M', strtotime($o['due'])),
        $o['payment']['title'] . ($late ? ' is ' . abs($o['days']) . ' day' . (abs($o['days']) === 1 ? '' : 's') . ' late.' : ($o['days'] === 0 ? ' is due today.' : ' is due in ' . $o['days'] . ' day' . ($o['days'] === 1 ? '' : 's') . '.'))
        . ' Pay it, then mark it paid.', '?p=money#upcoming', 'Payment dates'];
}
foreach (languages() as $lg) {
    [$st, $detail] = lang_status($lg);
    $stg = lang_stage_of(lang_stages((int)$lg['id']), lang_current_month($lg));
    $rows[] = [$lg['name'], $st, lang_progress($lg)['week'] . ' min', $detail . ($stg ? ' · ' . $stg['name'] : ''),
        "Behind on {$lg['name']} this week. A short session today keeps the streak alive; {$lg['daily_min']} minutes is enough.", '?p=goals&l=' . $lg['id'], 'Learn'];
}

$attention = array_values(array_filter($rows, fn($r) => in_array($r[1], ['warn', 'bad', 'none'], true) && $r[4] !== ''));
usort($attention, fn($a, $b) => ['bad' => 0, 'warn' => 1, 'none' => 2][$a[1]] <=> ['bad' => 0, 'warn' => 1, 'none' => 2][$b[1]]);
// Debts where unpaid interest is added at month end: warn while this month's interest is still unpaid.
$monthEnd = date('j M', strtotime('last day of this month'));
foreach ($loans as $l) {
    if (!$l['compounds'] || $l['balance'] <= 0.005) continue;
    [$mDue, $mPaid] = interest_this_month($l);
    if ($mDue - $mPaid < 1) continue;
    $attention[] = ['Interest', 'bad', '', '', money($mDue - $mPaid) . ' interest to ' . $l['lender'] . " is unpaid this month. If it isn't paid by $monthEnd, it's added to the debt and starts earning interest too.", '?p=debts', 'Record payment'];
}
$okN = count(array_filter($rows, fn($r) => $r[1] === 'ok'));
$scored = count(array_filter($rows, fn($r) => $r[1] !== 'none'));

// 36-month strip: past months scored on income vs target.
$strip = [];
for ($m = 1; $m <= 36; $m++) {
    $state = 'future';
    if ($started && $m < $cm) {
        $a = month_actuals($m);
        $state = $res['rows'][$m]['inc'] <= 0 ? 'future' : ($a['income'] >= $res['rows'][$m]['inc'] * 0.95 ? 'ok' : ($a['income'] >= $res['rows'][$m]['inc'] * 0.7 ? 'warn' : 'bad'));
    } elseif ($m === $cm) $state = 'now';
    $strip[$m] = $state;
}

// Debt path, actual vs model, all 36 months.
$actDebt = []; $modelDebt = [];
for ($m = 1; $m <= 36; $m++) { $modelDebt[$m] = (float)$res['rows'][$m]['debt']; $actDebt[$m] = $m <= $cm ? month_actuals($m)['debt'] : null; }

$paid = (float)(val("SELECT SUM(amount) FROM loan_moves WHERE kind = 'payment'") ?? 0);
$intPaid = (float)(val("SELECT SUM(interest) FROM loan_moves WHERE kind = 'payment'") ?? 0);
$LABEL = ['ok' => 'On track', 'warn' => 'Watch', 'bad' => 'Behind', 'none' => 'No data'];
?>
<p class="muted"><?php if ($scored): ?><strong><?= $okN ?> of <?= $scored ?> areas on track.</strong><?php endif; ?> <?= !$started ? 'The plan starts in ' . h(month_label(1)) . '; until then this shows where you stand going in.' : 'Phase goal: ' . h(fx($phase['goal'])) ?></p>

<section class="card">
  <div class="card-head"><h2>36 months</h2><span class="muted small"><?= h(month_label(1)) ?> – <?= h(month_label(36)) ?></span></div>
  <div class="strip" role="img" aria-label="Month <?= $cm ?> of 36. Past months coloured by income against target.">
    <?php foreach (phases() as $ph): ?>
      <div class="seg" style="grid-column:<?= (int)$ph['from_m'] ?> / <?= (int)$ph['to_m'] + 1 ?>"><span><?= h(fx($ph['name'])) ?></span></div>
    <?php endforeach; ?>
    <?php foreach ($strip as $m => $s): ?><a class="cell <?= $s ?>" style="grid-column:<?= $m ?>" href="?p=goals&amp;m=<?= $m ?>" title="Month <?= $m ?> · <?= h(month_label($m)) ?><?= $s === 'ok' ? ' · income on target' : ($s === 'warn' ? ' · income a bit short' : ($s === 'bad' ? ' · income well short' : '')) ?>"></a><?php endforeach; ?>
  </div>
  <div class="legend"><span><i class="sw bar" style="--c:var(--good)"></i>Income on target</span><span><i class="sw bar" style="--c:var(--warn)"></i>A bit short</span><span><i class="sw bar" style="--c:var(--bad)"></i>Well short</span><span><i class="sw bar" style="--c:var(--accent)"></i>Now</span></div>
</section>

<?php if ($attention): ?>
<section class="card attention">
  <h2>Needs attention</h2>
  <ul class="todo">
    <?php foreach ($attention as $r): ?>
      <li class="<?= $r[1] ?>"><span class="pill <?= $r[1] ?>"><?= h($r[0]) ?></span><span><?= h($r[4]) ?></span><a href="<?= h($r[5]) ?>"><?= h($r[6]) ?> →</a></li>
    <?php endforeach; ?>
  </ul>
</section>
<?php endif; ?>

<section class="card">
  <h2>Status by area</h2>
  <div class="tablewrap"><table class="board">
    <thead><tr><th>Area</th><th>Status</th><th class="r">Now</th><th>Compared with</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($rows as $r): ?>
      <tr><td><strong><?= h($r[0]) ?></strong></td><td><span class="pill <?= $r[1] ?>"><?= $LABEL[$r[1]] ?></span></td>
        <td class="r num"><?= $r[2] ?></td><td class="muted"><?= h($r[3]) ?></td><td class="r"><a href="<?= h($r[5]) ?>"><?= h($r[6]) ?></a></td></tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
</section>

<section class="card">
    <h2>Milestones</h2>
    <table class="kv"><tbody>
      <tr><th>Debt starts falling</th><td class="r num"><?= $sum['turn'] ? 'M' . $sum['turn'] . ' · ' . h(month_label($sum['turn'])) : '—' ?></td></tr>
      <tr><th>Income reaches <?= h(fx('$5,000')) ?></th><td class="r num"><?= $sum['five'] ? 'M' . $sum['five'] . ' · ' . h(month_label($sum['five'])) : '—' ?></td></tr>
      <tr><th>Debt-free</th><td class="r num"><?= $p['debt'] <= 0 ? 'No debt' : ($sum['free'] ? 'M' . $sum['free'] . ' · ' . h(month_label($sum['free'])) : 'after M36') ?></td></tr>
      <tr><th>Paid to lenders so far</th><td class="r num"><?= money($paid) ?></td></tr>
      <tr><th>Of which interest</th><td class="r num"><?= money($intPaid) ?></td></tr>
      <tr><th>This month’s milestone</th><td class="small"><?= h(fx($month['milestone'])) ?></td></tr>
    </tbody></table>
    <p class="muted small">Dates come from the plan model (base scenario). Change its assumptions under Debts → Debt-free?</p>
  </section>

