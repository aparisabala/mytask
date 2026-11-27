<?php
/* Debt sheet: list of debts, one-form payment entry for all debts, and a 12-month grid per plan year. */
$now = loans_with_balance('9999-12-31');
$open = array_values(array_filter($now, fn($l) => $l['balance'] > 0.005));
$total = 0.0; $intMonth = 0.0;
foreach ($now as $l) { $b = max(0, (float)$l['balance']); $total += $b; $intMonth += $b * $l['rate'] / 100; }
$startTotal = (float)(val('SELECT SUM(principal) FROM loans') ?? 0);
$last = [];
foreach (all("SELECT loan_id, d, amount FROM loan_moves WHERE kind = 'payment' ORDER BY d, id") as $r) $last[$r['loan_id']] = $r;

$year = max(1, min(3, (int)($_GET['y'] ?? ceil(current_month() / 12))));
$SHOW = ['balance' => 'Balance at month end', 'paid' => 'Paid', 'interest' => 'Interest paid', 'principal' => 'Principal paid', 'added' => 'Added to balance'];
$show = isset($SHOW[$_GET['show'] ?? '']) ? $_GET['show'] : 'balance';
$sheet = debt_sheet($year);
$cur = current_month();
$cell = function (int $id, int $m) use ($sheet, $show): ?float {
    if ($show === 'balance') return $sheet['bal'][$id][$m] ?? null;
    $f = $sheet['flow'][$id][$m] ?? null;
    if (!$f) return null;
    return $show === 'principal' ? $f['paid'] - $f['interest'] : $f[$show];
};
$rate = fn($r) => rtrim(rtrim(number_format((float)$r, 2), '0'), '.') . '%';
?>
<section class="card part" id="debts">
  <div class="card-head"><h2>Your debts</h2><span class="btns"><?= modal_button('m-debt', '+ Debt', 'btn small primary') ?><?php if ($open): ?><?= modal_button('m-pay', 'Record payments', 'btn small') ?><?php endif; ?></span></div>
  <div class="tablewrap"><table class="sheet">
    <thead><tr><th>Lender</th><th class="r">Started at</th><th>Owed as of</th><th class="r">Rate /mo</th><th>Relationship</th><th class="r">Owed now</th><th class="r">Interest /mo</th><th>Unpaid interest</th></tr></thead>
    <tbody>
    <?php foreach ($now as $i => $l): $b = max(0, (float)$l['balance']); ?>
      <tr><td><?= h($l['lender']) ?><?= $i === 0 && $b > 0.005 && count($open) > 1 ? ' <span class="pill in">Pay first</span>' : '' ?><?= $b <= 0.005 ? ' <span class="pill">Closed</span>' : '' ?></td>
        <td class="r num"><?= money((float)$l['principal']) ?></td><td class="num"><?= h($l['opened']) ?></td>
        <td class="r num"><?= $rate($l['rate']) ?></td><td><?= h($l['relationship']) ?></td>
        <td class="r num"><strong><?= money($b) ?></strong></td><td class="r num"><?= money($b * $l['rate'] / 100) ?></td><td><?= $l['compounds'] ? '<span class="pill out">Added to debt</span>' : '<span class="muted">Not added</span>' ?></td></tr>
    <?php endforeach; ?>
    </tbody>
    <tfoot>
      <?php if (count($now) > 1): ?>
      <tr class="sum"><td>Total</td><td class="r num"><?= money($startTotal) ?></td><td colspan="3"></td><td class="r num"><?= money($total) ?></td><td class="r num"><?= money($intMonth) ?></td><td></td></tr>
      <?php endif; ?>
    </tfoot>
  </table></div>
  <?php if (!$now): ?><p class="empty">No debts yet. Press “+ Debt” and add each one with what you owe today and its monthly interest rate.</p><?php endif; ?>
</section>

<?php if ($open): ob_start(); ?>
  <p class="muted small">Fill in only the debts you paid or that grew. Leave “Of which interest” blank to use this month's interest, capped at the payment. Where unpaid interest adds up, interest not paid by the month's last day is added to the debt then.</p>
  <?= form_open('sheet_save', 'stack') ?>
    <div class="row wrap">
      <div class="field"><label for="sd">Date</label><input type="date" id="sd" name="d" value="<?= today() ?>" required></div>
      <?php if ((int)val('SELECT COUNT(*) FROM accounts WHERE active = 1')): ?><div class="field"><label for="sacc">Paid from</label><select id="sacc" name="account_id"><?= account_options(null, '— not tracked') ?></select></div><?php endif; ?>
      <div class="field grow"><label for="sn">Note (optional)</label><input id="sn" name="note" maxlength="200" placeholder="e.g. Paid from client invoice"></div>
    </div>
    <div class="tablewrap"><table class="sheet">
      <thead><tr><th>Lender</th><th class="r">Owed now</th><th class="r">Interest due</th><th>Last payment</th><th class="r">Paid (৳)</th><th class="r">Of which interest (৳)</th><th class="r">Added to balance (৳)</th></tr></thead>
      <tbody>
      <?php foreach ($open as $l): $id = (int)$l['id']; $due = round(max(0, (float)$l['balance']) * $l['rate'] / 100, 2); $lp = $last[$id] ?? null; ?>
        <tr><td><?= h($l['lender']) ?></td><td class="r num"><?= money((float)$l['balance']) ?></td><td class="r num"><?= money($due) ?><?php if ($l['compounds']): [$mDue, $mPaid] = interest_this_month($l); $left = $mDue - $mPaid; ?><br><span class="small <?= $left >= 1 ? 'neg' : 'pos' ?>"><?= $left >= 1 ? money($left) . ' unpaid, added ' . date('j M', strtotime('last day of this month')) : 'paid this month' ?></span><?php endif; ?></td>
          <td class="num muted"><?= $lp ? h($lp['d']) . ' · ' . money((float)$lp['amount']) : '—' ?></td>
          <td><label class="sr-only" for="p<?= $id ?>">Paid to <?= h($l['lender']) ?></label><input type="number" id="p<?= $id ?>" name="paid_<?= $id ?>" min="0" step="0.01" inputmode="decimal"></td>
          <td><label class="sr-only" for="i<?= $id ?>">Interest part for <?= h($l['lender']) ?></label><input type="number" id="i<?= $id ?>" name="int_<?= $id ?>" min="0" step="0.01" inputmode="decimal" placeholder="<?= number_format($due, 2, '.', '') ?>"></td>
          <td><label class="sr-only" for="a<?= $id ?>">Added to <?= h($l['lender']) ?></label><input type="number" id="a<?= $id ?>" name="add_<?= $id ?>" min="0" step="0.01" inputmode="decimal"></td></tr>
      <?php endforeach; ?>
      </tbody>
    </table></div>
    <div><button class="btn primary">Save all</button></div>
  </form>
<?php echo modal('m-pay', 'Record payments', (string)ob_get_clean(), 'wide'); endif; ?>

<?php if ($now): ?>
<section class="card part" id="history">
  <div class="card-head"><h2>Each debt: history and changes</h2><a class="btn small" href="?p=export&amp;t=loans">Payments CSV</a></div>
  <p class="muted small">Open a debt to see every payment and addition, record one with a note, change its name or rate, or delete it.</p>
  <?php $firstId = $open[0]['id'] ?? null; ?>
    <?php foreach ($now as $l):
        $id = (int)$l['id']; $bal = max(0, (float)$l['balance']);
        $moves = all('SELECT * FROM loan_moves WHERE loan_id = ? ORDER BY d DESC, id DESC', [$id]);
        $suggest = round($bal * $l['rate'] / 100, 2); ?>
      <details class="loan">
        <summary>
          <span class="lname"><?= h($l['lender']) ?><?php if ($id === $firstId && count($open) > 1): ?> <span class="pill in">Pay first</span><?php endif; ?><?php if ($bal <= 0.005): ?> <span class="pill">Closed</span><?php endif; ?><?php if ($l['compounds']): ?> <span class="pill out" title="Unpaid interest is added to the balance at month end">Interest adds up</span><?php endif; ?></span>
          <span class="num"><?= money($bal) ?></span>
          <span class="num muted"><?= rtrim(rtrim(number_format((float)$l['rate'], 2), '0'), '.') ?>%/mo</span>
        </summary>
        <div class="loan-body">
          <p class="muted small">Started <?= h($l['opened']) ?> at <?= money((float)$l['principal']) ?><?= $l['relationship'] !== '' ? ' · ' . h($l['relationship']) : '' ?> · interest now about <?= money($suggest) ?>/month<?= $l['notes'] !== '' ? '<br>' . nl2br(h($l['notes'])) : '' ?></p>
          <?= form_open('move_add', 'row wrap') ?>
            <input type="hidden" name="loan_id" value="<?= $id ?>">
            <div class="field"><label for="mk<?= $id ?>">Record</label><select id="mk<?= $id ?>" name="kind"><option value="payment">Payment</option><option value="charge">Added to balance</option></select></div>
            <div class="field"><label for="md<?= $id ?>">Date</label><input type="date" id="md<?= $id ?>" name="d" value="<?= today() ?>" required></div>
            <div class="field"><label for="ma<?= $id ?>">Amount (৳)</label><input type="number" id="ma<?= $id ?>" name="amount" min="0.01" step="0.01" required></div>
            <div class="field"><label for="mi<?= $id ?>">Of which interest (৳)</label><input type="number" id="mi<?= $id ?>" name="interest" min="0" step="0.01" value="<?= $suggest ?>"></div>
            <?php if ((int)val('SELECT COUNT(*) FROM accounts WHERE active = 1')): ?><div class="field"><label for="mac<?= $id ?>">Paid from</label><select id="mac<?= $id ?>" name="account_id"><?= account_options(null, '— not tracked') ?></select></div><?php endif; ?>
            <div class="field grow"><label for="mn<?= $id ?>">Note</label><input id="mn<?= $id ?>" name="note" maxlength="200"></div>
            <button class="btn primary">Save</button>
          </form>
          <p class="muted small">“Added to balance” is for unpaid interest the lender adds, or more money borrowed from the same person.</p>
          <?php if ($moves): ?>
          <div class="tablewrap"><table>
            <thead><tr><th>Date</th><th>Type</th><th class="r">Amount</th><th class="r">Interest</th><th class="r">Principal</th><th>Note</th><th></th></tr></thead>
            <tbody><?php foreach ($moves as $mv): ?>
              <tr><td class="num"><?= h($mv['d']) ?></td><td><?= $mv['kind'] === 'payment' ? 'Payment' : ($mv['auto'] ? 'Unpaid interest' : 'Added') ?></td>
                <td class="r num"><?= money((float)$mv['amount']) ?></td><td class="r num"><?= $mv['kind'] === 'payment' ? money((float)$mv['interest']) : '—' ?></td>
                <td class="r num"><?= $mv['kind'] === 'payment' ? money($mv['amount'] - $mv['interest']) : '+' . money((float)$mv['amount']) ?></td>
                <td><?= h($mv['note']) ?></td><td><?= $mv['auto'] ? '<span class="muted small" title="Added automatically at month end">auto</span>' : delete_button('move_delete', (int)$mv['id'], 'record') ?></td></tr>
            <?php endforeach; ?></tbody></table></div>
          <?php endif; ?>
          <details class="edit"><summary>Edit or delete this debt (name, rate, notes)</summary>
            <?= form_open('loan_update', 'row wrap') ?>
              <input type="hidden" name="id" value="<?= $id ?>">
              <div class="field"><label for="ul<?= $id ?>">Lender</label><input id="ul<?= $id ?>" name="lender" value="<?= h($l['lender']) ?>" required></div>
              <div class="field"><label for="ur<?= $id ?>">Rate (%/month)</label><input type="number" id="ur<?= $id ?>" name="rate" min="0" max="100" step="0.01" value="<?= h($l['rate']) ?>" required></div>
              <div class="field"><label for="ux<?= $id ?>">Relationship</label><input id="ux<?= $id ?>" name="relationship" value="<?= h($l['relationship']) ?>"></div>
              <div class="field grow"><label for="un<?= $id ?>">Notes</label><input id="un<?= $id ?>" name="notes" value="<?= h($l['notes']) ?>"></div>
              <label class="check"><input type="checkbox" name="compounds" value="1"<?= $l['compounds'] ? ' checked' : '' ?>> Unpaid interest is added to what I owe</label>
              <button class="btn">Save</button>
            </form>
            <?= delete_button('loan_delete', $id, 'debt and its history') ?>
          </details>
        </div>
      </details>
    <?php endforeach; ?>
</section>
<?php endif; ?>

<section class="card part" id="grid">
  <div class="card-head">
    <h2>Month by month · Year <?= $year ?></h2>
    <form method="get" class="inline">
      <input type="hidden" name="p" value="debts">
      <label for="sy" class="sr-only">Year</label>
      <select id="sy" name="y" data-autosubmit><?php for ($y = 1; $y <= 3; $y++): ?><option value="<?= $y ?>"<?= $y === $year ? ' selected' : '' ?>>Year <?= $y ?> · <?= h(month_label($y * 12 - 11)) ?>–<?= h(month_label($y * 12)) ?></option><?php endfor; ?></select>
      <label for="ss" class="sr-only">Show</label>
      <select id="ss" name="show" data-autosubmit><?= options($SHOW, $show, true) ?></select>
      <noscript><button class="btn small">Show</button></noscript>
      <?php if ($sheet['loans']): ?><a class="btn small" href="?p=export&amp;t=loans">Payments CSV</a><?php endif; ?>
    </form>
  </div>
  <?php if (!$sheet['loans']): ?>
    <p class="empty">The grid fills in once you add a debt.</p>
  <?php else: ?>
  <div class="tablewrap"><table class="sheet grid">
    <thead><tr><th>Lender</th>
      <?php foreach ($sheet['months'] as $m): ?><th class="r<?= $m === $cur ? ' now' : '' ?>" title="Month <?= $m ?>"><?= h(month_start($m)->format('M y')) ?></th><?php endforeach; ?>
      <?php if ($show !== 'balance'): ?><th class="r">Year</th><?php endif; ?></tr></thead>
    <tbody>
    <?php $colSum = []; $grand = 0.0;
    foreach ($sheet['loans'] as $l): $id = (int)$l['id']; $rowSum = 0.0; ?>
      <tr><td><?= h($l['lender']) ?></td>
      <?php foreach ($sheet['months'] as $m): $v = $cell($id, $m);
          if ($v !== null) { $rowSum += $v; $colSum[$m] = ($colSum[$m] ?? 0) + $v; } ?>
        <td class="r num<?= $m === $cur ? ' now' : '' ?>"><?= $v === null ? '<span class="muted">—</span>' : money($v) ?></td>
      <?php endforeach; $grand += $rowSum; ?>
      <?php if ($show !== 'balance'): ?><td class="r num"><strong><?= money($rowSum) ?></strong></td><?php endif; ?></tr>
    <?php endforeach; ?>
    </tbody>
    <tfoot><tr class="sum"><td>Total</td>
      <?php foreach ($sheet['months'] as $m): ?><td class="r num<?= $m === $cur ? ' now' : '' ?>"><?= isset($colSum[$m]) ? money($colSum[$m]) : '—' ?></td><?php endforeach; ?>
      <?php if ($show !== 'balance'): ?><td class="r num"><?= money($grand) ?></td><?php endif; ?></tr></tfoot>
  </table></div>
  <p class="muted small"><?= $show === 'balance' ? 'Balance on the last day of each month; the current month shows today. Future months stay empty.' : 'Totals of what you recorded in each month.' ?> Records dated before <?= h(month_label(1)) ?> count in the first month. Highlighted: the current month.</p>
  <?php endif; ?>
</section>

<?= modal('m-debt', 'Add a debt',
    form_open('loan_add', 'stack')
    . '<div class="row"><div class="field"><label for="nl">Lender</label><input id="nl" name="lender" required maxlength="100" placeholder="Name or initials"></div>'
    . '<div class="field"><label for="nx">Relationship</label><input id="nx" name="relationship" maxlength="100" placeholder="Family, friend, moneylender…"></div></div>'
    . '<div class="row"><div class="field"><label for="np">You owe now (৳)</label><input type="number" id="np" name="principal" min="0" step="0.01" required inputmode="decimal"></div>'
    . '<div class="field"><label for="nr">Interest (% per month)</label><input type="number" id="nr" name="rate" min="0" max="100" step="0.01" required placeholder="3.5"></div></div>'
    . '<div class="field"><label for="no">Owed as of</label><input type="date" id="no" name="opened" value="' . today() . '" required></div>'
    . '<label class="check"><input type="checkbox" name="compounds" value="1"> Unpaid interest is added to what I owe</label>'
    . '<div class="field"><label for="nn">Notes (optional)</label><textarea id="nn" name="notes" rows="2" placeholder="Due dates, what was agreed"></textarea></div>'
    . '<button class="btn primary">Add debt</button></form>'
    . '<p class="muted small">Monthly rate from what you pay: interest per month ÷ amount × 100. Example: ৳20,000 ÷ ৳5,00,000 × 100 = 4%.</p>') ?>
