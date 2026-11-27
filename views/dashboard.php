<?php
$cm = current_month();
$raw = month_of_date(today());
$month = one('SELECT * FROM months WHERE m = ?', [$cm]);
$phase = phase_of($cm);
$tasks = all('SELECT * FROM tasks WHERE m = ? ORDER BY sort, id', [$cm]);
$doneN = count(array_filter($tasks, fn($t) => $t['done']));
$act = month_actuals($cm);
[$from, $to] = data_range($cm);
$loans = loans_with_balance();
$debt = total_debt();
$interestNow = 0.0;
foreach ($loans as $l) $interestNow += max(0, (float)$l['balance']) * $l['rate'] / 100;
$apps = (int)val('SELECT COUNT(*) FROM jobs WHERE d BETWEEN ? AND ?', [$from, $to]);
$target = (float)$month['base_income'];
$recent = all('SELECT * FROM entries ORDER BY d DESC, id DESC LIMIT 6');
$counts = task_counts();
$incomeTone = $act['income'] >= $target * .95 ? 'good' : '';
?>
<section class="page-head">
  <p class="eyebrow">Month <?= $cm ?> of 36 · <?= h(month_label($cm)) ?> · Phase <?= (int)$phase['id'] ?>: <?= h($phase['name']) ?></p>
  <h1><?= h($month['title']) ?></h1>
  <?php if ($raw < 1): ?><p class="muted">Your plan starts in <?= h(month_label(1)) ?>. Nothing stops you from starting month 1 today.</p><?php endif; ?>
</section>

<div class="tiles">
  <?= tile('Debt now', $debt === null ? '—' : money($debt), $debt === null ? '<a href="?p=loans">Add your loans</a> to track it' : count($loans) . ' loan' . (count($loans) === 1 ? '' : 's'), $debt === null ? '' : 'debt') ?>
  <?= tile('Interest per month', $debt === null ? '—' : money($interestNow), 'at today’s rates') ?>
  <?= tile('Income this month', money($act['income']), 'target ' . money($target), $incomeTone) ?>
  <?= tile('Left after costs and loans', money($act['net'], true), 'this month', $act['net'] < 0 ? 'bad' : '') ?>
  <?= tile('Applications', (string)$apps, 'this month') ?>
</div>

<div class="grid2">
  <section class="card">
    <div class="card-head"><h2>This month’s tasks</h2><span class="num muted"><?= $doneN ?>/<?= count($tasks) ?></span></div>
    <?= progress($doneN, count($tasks)) ?>
    <ul class="tasks"><?php foreach ($tasks as $t) echo task_row($t); ?></ul>
    <div class="milestone"><b>Milestone:</b> <?= h($month['milestone']) ?></div>
    <a href="?p=plan&amp;m=<?= $cm ?>">Open month <?= $cm ?> in the plan →</a>
  </section>
  <section class="card">
    <h2>Add income or expense</h2>
    <?= entry_form() ?>
    <h3>Recent</h3>
    <?= entries_table($recent, false) ?>
  </section>
</div>

<section class="card">
  <h2>Phases</h2>
  <div class="phases">
  <?php foreach (phases() as $p):
      $n = $d = 0;
      for ($m = (int)$p['from_m']; $m <= (int)$p['to_m']; $m++) { $n += $counts[$m][0] ?? 0; $d += $counts[$m][1] ?? 0; } ?>
    <a class="phase<?= (int)$p['id'] === (int)$phase['id'] ? ' current' : '' ?>" href="?p=plan&amp;m=<?= (int)$p['from_m'] ?>">
      <span class="range num">Months <?= (int)$p['from_m'] ?>–<?= (int)$p['to_m'] ?></span>
      <strong><?= h($p['name']) ?></strong>
      <span class="muted small"><?= h($p['target']) ?>/mo</span>
      <?= progress($d, $n, "$d of $n tasks done") ?>
    </a>
  <?php endforeach; ?>
  </div>
</section>
