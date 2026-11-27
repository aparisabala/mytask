<?php
/* Debts: the money you owe (list, payments, history, month grid) and when you'll be debt-free. */
$all = loans_with_balance('9999-12-31');
$open = array_filter($all, fn($l) => $l['balance'] > 0.005);
$total = 0.0; $intMonth = 0.0;
foreach ($all as $l) { $b = max(0, (float)$l['balance']); $total += $b; $intMonth += $b * $l['rate'] / 100; }
$startTotal = (float)(val('SELECT SUM(principal) FROM loans') ?? 0);
[$p, , $sum] = run_sim();
?>
<section class="page-head">
  <p class="eyebrow">Debts</p>
  <h1>Debts</h1>
  <p class="muted">Everything you owe, money others owe you, and when you’ll be debt-free.</p>
</section>

<div class="tiles">
  <?= tile('You owe', money($total), count($open) . ' open debt' . (count($open) === 1 ? '' : 's'), $total > 0 ? 'debt' : '') ?>
  <?= tile('Since you started', $startTotal > 0 ? money($total - $startTotal, true) : '—', $startTotal <= 0 ? 'add your debts' : ($total <= $startTotal ? 'paid down' : 'more than at start'), $startTotal > 0 && $total < $startTotal ? 'good' : '') ?>
  <?= tile('Interest per month', money($intMonth), $total > 0 ? 'average ' . number_format($intMonth / $total * 100, 2) . '%' : 'at current rates') ?>
  <?= tile('Debt-free', $p['debt'] <= 0 ? 'No debt' : ($sum['free'] ? h(month_label($sum['free'])) : 'Not in 36 mo'), $p['debt'] > 0 ? 'if things go as planned' : '', $p['debt'] > 0 ? ($sum['free'] ? 'good' : 'bad') : '') ?>
</div>


<?= section_tabs(['debts' => 'Debts', 'history' => 'History', 'grid' => 'By month', 'lent' => 'Lent out', 'debtfree' => 'Debt-free?']) ?>

<?= partial('sheet') ?>

<section class="part" id="lent"><h2 class="part-title">Money you lent</h2><?= partial('lent') ?></section>

<section class="part" id="debtfree"><h2 class="part-title">When will I be debt-free?</h2><?= partial('simulator') ?></section>
