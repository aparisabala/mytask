<?php
/* Money: what you have (balances), this month in and out, payments coming up, and the income you plan. */
$cm = current_month();
$act = month_actuals($cm);
$hasAccounts = (bool)val('SELECT COUNT(*) FROM accounts WHERE active = 1');
$have = total_balance();
$open = pay_open(30);
$late = count(array_filter($open, fn($o) => $o['days'] < 0));
$next = null; foreach ($open as $o) if ($o['days'] >= 0) { $next = $o; break; }
$planned = planned_income($cm);
?>
<section class="page-head">
  <p class="eyebrow">Money</p>
  <h1>Money</h1>
  <p class="muted">What you have, what came in and went out this month, what you must pay soon, and what you expect to earn.</p>
</section>

<div class="tiles">
  <?= tile('You have', $hasAccounts ? money($have) : '—', $hasAccounts ? 'in all accounts' : 'add your accounts below', $hasAccounts ? ($have < 0 ? 'bad' : 'good') : '') ?>
  <?= tile('Came in', money($act['income']), h(month_label($cm)) . ($planned > 0 ? ' · plan ' . money($planned) : '')) ?>
  <?= tile('Went out', money($act['expense'] + $act['paid']), 'costs + debt payments') ?>
  <?= tile('Next payment', $next ? h(date('j M', strtotime($next['due']))) : '—', $late ? "<span class='neg'>$late late</span>" : ($next ? h($next['payment']['title']) : 'none in 30 days'), $late ? 'bad' : '') ?>
</div>

<div class="actions">
  <?= modal_button('m-entry', '+ Income or cost') ?>
  <?= modal_button('m-payment', '+ Payment date', 'btn') ?>
  <details class="menu">
    <summary class="btn">More…</summary>
    <div class="menu-list">
      <?= modal_button('m-account', 'Add an account', 'menu-item') ?>
      <?php if ((int)val('SELECT COUNT(*) FROM accounts WHERE active = 1') >= 2): ?><?= modal_button('m-transfer', 'Move money between accounts', 'menu-item') ?><?php endif; ?>
      <?= modal_button('m-income', 'Add planned income', 'menu-item') ?>
    </div>
  </details>
</div>

<?= section_tabs(['balances' => 'Balances', 'month' => 'This month', 'upcoming' => 'Payments due', 'plan' => 'Income plan']) ?>

<section class="part" id="balances"><h2 class="part-title">Balances</h2><?= partial('balances') ?></section>
<section class="part" id="month"><h2 class="part-title">This month</h2><?= partial('costs') ?></section>
<section class="part" id="upcoming"><h2 class="part-title">Payments due</h2><?= partial('payments') ?></section>
<section class="part" id="plan"><h2 class="part-title">Income plan</h2><?= partial('income') ?></section>

<?= modal('m-entry', 'Add income or cost', entry_form()) ?>
