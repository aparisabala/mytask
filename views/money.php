<?php
$m = (int)($_GET['m'] ?? current_month());
$m = max(1, min(36, $m));
[$from, $to] = data_range($m);
$rows = all('SELECT * FROM entries WHERE d BETWEEN ? AND ? ORDER BY d DESC, id DESC', [$from, $to]);
$inc = category_totals('income', $from, $to);
$exp = category_totals('expense', $from, $to);
$act = month_actuals($m);
?>
<section class="page-head">
  <p class="eyebrow">Data input</p>
  <h1>Money in and out</h1>
  <p class="muted">Record every payment you receive and every living cost. Loan payments go on the Loans page so interest and principal stay separate.</p>
</section>

<div class="grid2">
  <section class="card"><h2>Add an entry</h2><?= entry_form() ?></section>
  <section class="card">
    <form method="get" class="inline">
      <input type="hidden" name="p" value="money">
      <label for="mm">Showing</label>
      <select id="mm" name="m" data-autosubmit>
        <?php for ($i = 1; $i <= 36; $i++): ?><option value="<?= $i ?>"<?= $i === $m ? ' selected' : '' ?>>Month <?= $i ?> · <?= h(month_label($i)) ?></option><?php endfor; ?>
      </select>
      <noscript><button class="btn small">Show</button></noscript>
    </form>
    <div class="tiles three">
      <?= tile('Income', money($act['income'])) ?>
      <?= tile('Living costs', money($act['expense'])) ?>
      <?= tile('Loan payments', money($act['paid'])) ?>
    </div>
    <div class="split">
      <div><h3>Income by source</h3><?= breakdown($inc, $act['income']) ?></div>
      <div><h3>Costs by type</h3><?= breakdown($exp, $act['expense']) ?></div>
    </div>
  </section>
</div>

<section class="card">
  <div class="card-head"><h2>Entries in <?= h(month_label($m)) ?><?= $m === 1 ? ' and earlier' : '' ?></h2><a class="btn small" href="?p=export&amp;t=entries">Download all as CSV</a></div>
  <?= entries_table($rows) ?>
</section>
