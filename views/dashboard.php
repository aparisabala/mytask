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
$target = planned_income($cm);
$recent = all('SELECT e.*, a.name AS account FROM entries e LEFT JOIN accounts a ON a.id = e.account_id ORDER BY e.d DESC, e.id DESC LIMIT 6');
$counts = task_counts();
$incomeTone = $act['income'] >= $target * .95 ? 'good' : '';
?>
<div class="grid2">
  <section class="card">
    <div class="card-head"><h2>This month’s tasks</h2><span class="num muted"><?= $doneN ?>/<?= count($tasks) ?></span></div>
    <?= progress($doneN, count($tasks)) ?>
    <ul class="tasks"><?php foreach ($tasks as $t) echo task_row($t); ?></ul>
    <div class="milestone"><b>Milestone:</b> <?= h(fx($month['milestone'])) ?></div>
    <a href="?p=goals&amp;m=<?= $cm ?>#plan">All of month <?= $cm ?> in Goals →</a>
  </section>
  <section class="card">
    <div class="card-head"><h2>Recent income and costs</h2><?= modal_button('m-entry', '+ Add', 'btn small primary') ?></div>
    <?= entries_table($recent, false) ?>
    <a href="?p=money#month">All of this month in Money →</a>
  </section>
</div>
