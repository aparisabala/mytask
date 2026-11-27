<?php
$loans = loans_with_balance('9999-12-31');
$total = 0.0; $interest = 0.0;
foreach ($loans as $l) { $b = max(0, (float)$l['balance']); $total += $b; $interest += $b * $l['rate'] / 100; }
$open = array_values(array_filter($loans, fn($l) => $l['balance'] > 0.005));
$firstId = $open[0]['id'] ?? null; // already sorted by rate, highest first
$paidAll = (float)(val("SELECT SUM(amount) FROM loan_moves WHERE kind = 'payment'") ?? 0);
$intAll = (float)(val("SELECT SUM(interest) FROM loan_moves WHERE kind = 'payment'") ?? 0);
?>
<section class="page-head">
  <p class="eyebrow">Data input</p>
  <h1>Loans</h1>
  <p class="muted">Enter each loan once with what you owe today. Then record every payment, and how much of it was interest. Lower a rate here when a lender agrees to it.</p>
</section>

<?php if ($loans): ?>
<div class="tiles">
  <?= tile('Total owed', money($total), count($open) . ' open', 'debt') ?>
  <?= tile('Interest per month', money($interest), 'at current rates') ?>
  <?= tile('Average rate', $total > 0 ? number_format($interest / $total * 100, 2) . '%' : '—', 'per month') ?>
  <?= tile('Paid so far', money($paidAll), money($intAll) . ' of it interest') ?>
</div>
<?php endif; ?>

<div class="grid2 wide-left">
  <section class="card">
    <div class="card-head"><h2>Your loans</h2><?php if ($loans): ?><a class="btn small" href="?p=export&amp;t=loans">Payments CSV</a><?php endif; ?></div>
    <?php if (!$loans): ?>
      <p class="empty">No loans yet. Add each one with the form. Start with the one that worries you most.</p>
    <?php endif; ?>
    <?php foreach ($loans as $l):
        $id = (int)$l['id']; $bal = max(0, (float)$l['balance']);
        $moves = all('SELECT * FROM loan_moves WHERE loan_id = ? ORDER BY d DESC, id DESC', [$id]);
        $suggest = round($bal * $l['rate'] / 100, 2); ?>
      <details class="loan"<?= count($loans) <= 3 ? ' open' : '' ?>>
        <summary>
          <span class="lname"><?= h($l['lender']) ?><?php if ($id === $firstId && count($open) > 1): ?> <span class="pill in">Pay first</span><?php endif; ?><?php if ($bal <= 0.005): ?> <span class="pill">Closed</span><?php endif; ?></span>
          <span class="num"><?= money($bal) ?></span>
          <span class="num muted"><?= rtrim(rtrim(number_format((float)$l['rate'], 2), '0'), '.') ?>%/mo</span>
        </summary>
        <div class="loan-body">
          <p class="muted small">Started <?= h($l['opened']) ?> at <?= money((float)$l['principal']) ?><?= $l['relationship'] !== '' ? ' · ' . h($l['relationship']) : '' ?> · interest now about <?= money($suggest) ?>/month<?= $l['notes'] !== '' ? '<br>' . nl2br(h($l['notes'])) : '' ?></p>
          <?= form_open('move_add', 'row wrap') ?>
            <input type="hidden" name="loan_id" value="<?= $id ?>">
            <div class="field"><label for="mk<?= $id ?>">Record</label><select id="mk<?= $id ?>" name="kind"><option value="payment">Payment</option><option value="charge">Added to balance</option></select></div>
            <div class="field"><label for="md<?= $id ?>">Date</label><input type="date" id="md<?= $id ?>" name="d" value="<?= today() ?>" required></div>
            <div class="field"><label for="ma<?= $id ?>">Amount ($)</label><input type="number" id="ma<?= $id ?>" name="amount" min="0.01" step="0.01" required></div>
            <div class="field"><label for="mi<?= $id ?>">Of which interest ($)</label><input type="number" id="mi<?= $id ?>" name="interest" min="0" step="0.01" value="<?= $suggest ?>"></div>
            <div class="field grow"><label for="mn<?= $id ?>">Note</label><input id="mn<?= $id ?>" name="note" maxlength="200"></div>
            <button class="btn primary">Save</button>
          </form>
          <p class="muted small">“Added to balance” is for unpaid interest the lender adds, or more money borrowed from the same person.</p>
          <?php if ($moves): ?>
          <div class="tablewrap"><table>
            <thead><tr><th>Date</th><th>Type</th><th class="r">Amount</th><th class="r">Interest</th><th class="r">Principal</th><th>Note</th><th></th></tr></thead>
            <tbody><?php foreach ($moves as $mv): ?>
              <tr><td class="num"><?= h($mv['d']) ?></td><td><?= $mv['kind'] === 'payment' ? 'Payment' : 'Added' ?></td>
                <td class="r num"><?= money((float)$mv['amount']) ?></td><td class="r num"><?= $mv['kind'] === 'payment' ? money((float)$mv['interest']) : '—' ?></td>
                <td class="r num"><?= $mv['kind'] === 'payment' ? money($mv['amount'] - $mv['interest']) : '+' . money((float)$mv['amount']) ?></td>
                <td><?= h($mv['note']) ?></td><td><?= delete_button('move_delete', (int)$mv['id'], 'record') ?></td></tr>
            <?php endforeach; ?></tbody></table></div>
          <?php endif; ?>
          <details class="edit"><summary>Edit loan (rate, name, notes)</summary>
            <?= form_open('loan_update', 'row wrap') ?>
              <input type="hidden" name="id" value="<?= $id ?>">
              <div class="field"><label for="ul<?= $id ?>">Lender</label><input id="ul<?= $id ?>" name="lender" value="<?= h($l['lender']) ?>" required></div>
              <div class="field"><label for="ur<?= $id ?>">Rate (%/month)</label><input type="number" id="ur<?= $id ?>" name="rate" min="0" max="100" step="0.01" value="<?= h($l['rate']) ?>" required></div>
              <div class="field"><label for="ux<?= $id ?>">Relationship</label><input id="ux<?= $id ?>" name="relationship" value="<?= h($l['relationship']) ?>"></div>
              <div class="field grow"><label for="un<?= $id ?>">Notes</label><input id="un<?= $id ?>" name="notes" value="<?= h($l['notes']) ?>"></div>
              <button class="btn">Save</button>
            </form>
            <?= delete_button('loan_delete', $id, 'loan and its history') ?>
          </details>
        </div>
      </details>
    <?php endforeach; ?>
  </section>

  <section class="card">
    <h2>Add a loan</h2>
    <?= form_open('loan_add', 'stack') ?>
      <div class="field"><label for="ll">Lender</label><input id="ll" name="lender" required maxlength="100" placeholder="Name or initials"></div>
      <div class="row">
        <div class="field"><label for="lp">Amount owed ($)</label><input type="number" id="lp" name="principal" min="0" step="0.01" required></div>
        <div class="field"><label for="lr">Interest (%/month)</label><input type="number" id="lr" name="rate" min="0" max="100" step="0.01" required placeholder="3.5"></div>
      </div>
      <div class="field"><label for="lo">Owed as of</label><input type="date" id="lo" name="opened" value="<?= today() ?>" required></div>
      <div class="field"><label for="lx">Relationship</label><input id="lx" name="relationship" maxlength="100" placeholder="Family, friend, moneylender…"></div>
      <div class="field"><label for="ln">Notes</label><textarea id="ln" name="notes" rows="2" placeholder="Due dates, what was agreed"></textarea></div>
      <button class="btn primary">Add loan</button>
    </form>
    <p class="muted small">Monthly rate from what you pay: interest per month ÷ amount × 100. Example: $600 ÷ $17,000 × 100 = 3.5%.</p>
  </section>
</div>
