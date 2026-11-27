<?php
/* Money → This month: income and costs for one month, by source and type, and the list of entries. */
$m = (int)($_GET['m'] ?? current_month());
$m = max(1, min(36, $m));
[$from, $to] = data_range($m);
$rows = all('SELECT e.*, a.name AS account FROM entries e LEFT JOIN accounts a ON a.id = e.account_id WHERE e.d BETWEEN ? AND ? ORDER BY e.d DESC, e.id DESC', [$from, $to]);
$inc = category_totals('income', $from, $to);
$exp = category_totals('expense', $from, $to);
$act = month_actuals($m);
?>
<section class="card">
  <div class="card-head">
    <form method="get" class="inline">
      <input type="hidden" name="p" value="money">
      <label for="mm" class="sr-only">Month</label>
      <select id="mm" name="m" data-autosubmit>
        <?php for ($i = 1; $i <= 36; $i++): ?><option value="<?= $i ?>"<?= $i === $m ? ' selected' : '' ?>>Month <?= $i ?> · <?= h(month_label($i)) ?></option><?php endfor; ?>
      </select>
      <noscript><button class="btn small">Show</button></noscript>
    </form>
    <?= modal_button('m-entry', '+ Income or cost', 'btn small primary') ?>
  </div>
  <div class="tiles three">
    <?= tile('Came in', money($act['income'])) ?>
    <?= tile('Living costs', money($act['expense'])) ?>
    <?= tile('Debt payments', money($act['paid'])) ?>
  </div>
  <div class="split">
    <div><h3>Income by source</h3><?= breakdown($inc, $act['income']) ?></div>
    <div><h3>Costs by type</h3><?= breakdown($exp, $act['expense']) ?></div>
  </div>
  <h3>Entries in <?= h(month_label($m)) ?><?= $m === 1 ? ' and earlier' : '' ?></h3>
  <?= entries_table($rows) ?>
  <p class="muted small">Debt payments are recorded under Debts, so interest and principal stay separate. <a href="?p=export&amp;t=entries">Download all entries as CSV</a></p>
</section>
