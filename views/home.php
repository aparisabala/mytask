<?php
/* Home: how things are going (Status), this month (tasks, recent money), and progress over time (charts). */
$cm = current_month();
$month = one('SELECT * FROM months WHERE m = ?', [$cm]);
$phase = phase_of($cm);
$act = month_actuals($cm);
$target = planned_income($cm);
$have = total_balance();
$hasAccounts = (bool)val('SELECT COUNT(*) FROM accounts WHERE active = 1');
$owed = total_debt();
$next = null; foreach (pay_open(60) as $o) if ($o['days'] >= 0) { $next = $o; break; }
$late = count(array_filter(pay_open(0), fn($o) => $o['days'] < 0));
?>
<section class="page-head">
  <p class="eyebrow">Month <?= $cm ?> of 36 · <?= h(month_label($cm)) ?> · Phase <?= (int)$phase['id'] ?>: <?= h(fx($phase['name'])) ?></p>
  <h1><?= h(fx($month['title'])) ?></h1>
  <?php if (month_of_date(today()) < 1): ?><p class="muted">Your plan starts in <?= h(month_label(1)) ?>. Nothing stops you from starting today.</p><?php endif; ?>
</section>

<div class="tiles">
  <?= tile('You have', $hasAccounts ? money($have) : '—', $hasAccounts ? 'in all accounts' : '<a href="?p=money#balances">add your accounts</a>', $hasAccounts ? ($have < 0 ? 'bad' : 'good') : '') ?>
  <?= tile('You owe', money($owed), '<a href="?p=debts">Debts</a>', $owed > 0 ? 'debt' : '') ?>
  <?= tile('Income this month', money($act['income']), $target > 0 ? 'plan ' . money($target) : '<a href="?p=money#plan">no plan yet</a>', $target > 0 && $act['income'] >= $target * .95 ? 'good' : '') ?>
  <?= tile('Left over', money($act['net'], true), 'after costs and debt payments', $act['net'] < 0 ? 'bad' : '') ?>
  <?= tile('Next payment', $next ? h(date('j M', strtotime($next['due']))) : '—', $late ? "<span class='neg'>$late late</span>" : ($next ? h($next['payment']['title']) : '<a href="?p=money#upcoming">add payment dates</a>'), $late ? 'bad' : '') ?>
</div>

<div class="actions"><?= modal_button('m-entry', '+ Income or cost') ?></div>

<?= section_tabs(['status' => 'Status', 'month' => 'This month', 'progress' => 'Progress']) ?>

<section class="part" id="status"><h2 class="part-title">Status</h2><?= partial('overview') ?></section>
<section class="part" id="month"><h2 class="part-title">This month</h2><?= partial('dashboard') ?></section>
<section class="part" id="progress"><h2 class="part-title">Progress</h2><?= partial('report') ?></section>

<?= modal('m-entry', 'Add income or cost', entry_form()) ?>
