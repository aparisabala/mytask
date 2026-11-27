<?php
$upto = max(1, min(36, month_of_date(today())));
$n = max($upto, 6);
[$p, $res, $sum] = run_sim('base');
$rows = [];
$actInc = $tgtInc = $actDebt = $modelDebt = [];
for ($m = 1; $m <= $n; $m++) {
    $a = month_actuals($m);
    $target = (float)$res['rows'][$m]['inc'];
    $rows[$m] = $a + ['target' => $target, 'model' => $res['rows'][$m]['debt']];
    $actInc[$m] = $a['started'] ? $a['income'] : null;
    $tgtInc[$m] = $target;
    $actDebt[$m] = $a['debt'];
    $modelDebt[$m] = $res['rows'][$m]['debt'];
}
[$from] = data_range(1);
$to = month_range($upto)[1];
$streams = category_totals('income', $from, $to);
$costs = category_totals('expense', $from, $to);
$incTotal = array_sum(array_column($streams, 'total'));
$expTotal = array_sum(array_column($costs, 'total'));
$top = $streams[0] ?? null;
$topShare = $top && $incTotal > 0 ? $top['total'] / $incTotal * 100 : 0;
$counts = task_counts();
$funnel = array_column(all('SELECT status, COUNT(*) n FROM jobs GROUP BY status'), 'n', 'status');
$moods = array_column(all('SELECT m, mood FROM reviews WHERE mood IS NOT NULL'), 'mood', 'm');
$paid = (float)(val("SELECT SUM(amount) FROM loan_moves WHERE kind = 'payment'") ?? 0);
$intPaid = (float)(val("SELECT SUM(interest) FROM loan_moves WHERE kind = 'payment'") ?? 0);
$debtNow = total_debt();
$firstDebt = null;
foreach ($actDebt as $v) if ($v !== null) { $firstDebt = $v; break; }
?>
<section class="page-head">
  <p class="eyebrow">Report · months 1–<?= $upto ?> · <?= h(month_label(1)) ?> to <?= h(month_label($upto)) ?></p>
  <h1>How it’s going</h1>
  <p class="muted">Actual numbers from Money, Loans and Jobs, compared with the base plan using your simulator settings.</p>
</section>

<div class="tiles">
  <?= tile('Income so far', money($incTotal), 'plan ' . money(array_sum(array_slice($tgtInc, 0, $upto)))) ?>
  <?= tile('Debt now', money($debtNow), $firstDebt !== null && $debtNow !== null ? money($debtNow - $firstDebt, true) . ' since month 1' : 'add loans to track', 'debt') ?>
  <?= tile('Paid to lenders', money($paid), money($intPaid) . ' was interest') ?>
  <?= tile('Debt-free (model)', $sum['free'] ? 'Month ' . $sum['free'] : '> 36 mo', $sum['free'] ? h(month_label($sum['free'])) : '') ?>
</div>

<div class="grid2">
  <section class="card">
    <h2>Income: actual vs plan</h2>
    <?= svg_chart([
        ['name' => 'Actual income', 'color' => 'var(--accent)', 'type' => 'bar', 'data' => $actInc],
        ['name' => 'Plan target', 'color' => 'var(--muted)', 'dash' => true, 'data' => $tgtInc],
    ], $n, ['label' => 'Monthly income, actual and plan']) ?>
  </section>
  <section class="card">
    <h2>Debt: actual vs model</h2>
    <?= svg_chart([
        ['name' => 'Actual debt', 'color' => 'var(--debt)', 'dots' => true, 'data' => $actDebt],
        ['name' => 'Model', 'color' => 'var(--muted)', 'dash' => true, 'data' => $modelDebt],
    ], $n, ['label' => 'Debt at month end, actual and model']) ?>
  </section>
</div>

<section class="card">
  <div class="card-head"><h2>Month by month</h2>
    <span class="downloads"><a class="btn small" href="?p=export&amp;t=entries">Money CSV</a><a class="btn small" href="?p=export&amp;t=loans">Loans CSV</a><a class="btn small" href="?p=export&amp;t=jobs">Jobs CSV</a><a class="btn small" href="?p=export&amp;t=tasks">Tasks CSV</a></span>
  </div>
  <div class="tablewrap"><table>
    <thead><tr><th>Month</th><th class="r">Income</th><th class="r">Target</th><th class="r">Living</th><th class="r">Loan paid</th><th class="r">Interest</th><th class="r">Left over</th><th class="r">Debt end</th><th class="r">Model</th><th class="r">Tasks</th><th>Mood</th></tr></thead>
    <tbody>
    <?php for ($m = 1; $m <= $upto; $m++): $r = $rows[$m]; [$tn, $td] = $counts[$m] ?? [0, 0];
        $gap = $r['income'] - $r['target']; ?>
      <tr><td><?= $m ?> · <?= h(month_label($m)) ?></td>
        <td class="r num"><?= money($r['income']) ?></td>
        <td class="r num <?= $r['income'] > 0 ? ($gap >= -0.05 * $r['target'] ? 'pos' : 'neg') : '' ?>"><?= money($r['target']) ?></td>
        <td class="r num"><?= money($r['expense']) ?></td>
        <td class="r num"><?= money($r['paid']) ?></td>
        <td class="r num"><?= money($r['interest']) ?></td>
        <td class="r num <?= $r['net'] < 0 ? 'neg' : '' ?>"><?= money($r['net'], true) ?></td>
        <td class="r num"><?= money($r['debt']) ?></td>
        <td class="r num muted"><?= money($r['model']) ?></td>
        <td class="r num"><?= $td ?>/<?= $tn ?></td>
        <td><?= isset($moods[$m]) ? str_repeat('●', (int)$moods[$m]) . '<span class="muted">' . str_repeat('○', 5 - (int)$moods[$m]) . '</span>' : '' ?></td></tr>
    <?php endfor; ?>
    </tbody>
  </table></div>
</section>

<div class="grid3">
  <section class="card">
    <h3>Income streams</h3>
    <?php if (!$streams): ?><p class="empty">No income recorded yet.</p><?php else: ?>
      <ul class="breakdown"><?php foreach ($streams as $s): $pct = $s['total'] / $incTotal * 100; ?>
        <li><span><?= h($s['category']) ?></span><span class="num"><?= round($pct) ?>%</span><div class="bar"><i style="width:<?= round($pct) ?>%"></i></div></li>
      <?php endforeach; ?></ul>
      <?php if ($topShare > 70 && $upto >= 19): ?><p class="status warn">▲ <?= h($top['category']) ?> is <?= round($topShare) ?>% of income. The year-3 goal is no source above 70%.</p><?php endif; ?>
    <?php endif; ?>
  </section>
  <section class="card">
    <h3>Living costs</h3>
    <?php if (!$costs): ?><p class="empty">No costs recorded yet.</p><?php else: ?>
      <ul class="breakdown"><?php foreach ($costs as $c): $pct = $c['total'] / $expTotal * 100; ?>
        <li><span><?= h($c['category']) ?></span><span class="num"><?= money((float)$c['total']) ?></span><div class="bar"><i style="width:<?= round($pct) ?>%"></i></div></li>
      <?php endforeach; ?></ul>
      <p class="muted small">Average <?= money($expTotal / $upto) ?> per month.</p>
    <?php endif; ?>
  </section>
  <section class="card">
    <h3>Applications</h3>
    <?php $jt = array_sum($funnel); if (!$jt): ?><p class="empty">No applications recorded yet.</p><?php else: ?>
      <ul class="breakdown"><?php foreach (JOB_STATUSES as $k => $lab): $c = (int)($funnel[$k] ?? 0); ?>
        <li><span><?= h($lab) ?></span><span class="num"><?= $c ?></span><div class="bar"><i style="width:<?= round($c / $jt * 100) ?>%"></i></div></li>
      <?php endforeach; ?></ul>
    <?php endif; ?>
  </section>
</div>

<section class="card">
  <h3>Tasks by phase</h3>
  <div class="phases">
  <?php foreach (phases() as $ph): $tn = $td = 0;
      for ($m = (int)$ph['from_m']; $m <= (int)$ph['to_m']; $m++) { $tn += $counts[$m][0] ?? 0; $td += $counts[$m][1] ?? 0; } ?>
    <div class="phase"><span class="range num">Months <?= (int)$ph['from_m'] ?>–<?= (int)$ph['to_m'] ?></span><strong><?= h($ph['name']) ?></strong><?= progress($td, $tn) ?><span class="num small"><?= $td ?>/<?= $tn ?></span></div>
  <?php endforeach; ?>
  </div>
</section>
