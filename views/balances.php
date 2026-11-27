<?php
/* Money → Balances: how much is in each place you keep money (bank, mobile wallet, cash), and in total. */
$accts = accounts_with_balance();
$total = array_sum(array_column($accts, 'balance'));
$sel = (int)($_GET['a'] ?? ($accts[0]['id'] ?? 0));
$selAcct = null; foreach ($accts as $a) if ((int)$a['id'] === $sel) $selAcct = $a;
$transfers = all('SELECT t.*, f.name AS from_name, tt.name AS to_name FROM transfers t JOIN accounts f ON f.id = t.from_id JOIN accounts tt ON tt.id = t.to_id ORDER BY t.d DESC, t.id DESC LIMIT 8');
$stale = fn(?string $d) => $d === null || days_between($d, today()) > 30;
$WHAT = ['set' => 'Balance set', 'income' => 'Income', 'expense' => 'Cost', 'loan' => 'Debt payment', 'in' => 'Transfer in', 'out' => 'Transfer out', 'lent' => 'Lent out'];
?>
<section class="card">
  <div class="card-head">
    <h3>Your accounts</h3>
    <span class="btns"><?= modal_button('m-account', '+ Account', 'btn small primary') ?><?php if (count($accts) >= 2): ?><?= modal_button('m-transfer', 'Move money', 'btn small') ?><?php endif; ?></span>
  </div>
  <?php if (!$accts): ?>
    <p class="empty">No accounts yet. Add each place you keep money (BRAC Bank, bKash, cash…) with what it holds today.</p>
  <?php else: ?>
  <div class="tablewrap"><table class="sheet">
    <thead><tr><th>Account</th><th class="r">Balance now</th><th>Last checked</th><th>Correct it to what it really holds</th></tr></thead>
    <tbody>
    <?php foreach ($accts as $a): $id = (int)$a['id']; ?>
      <tr<?= $id === $sel ? ' class="cur"' : '' ?>>
        <td><a href="?p=money&amp;a=<?= $id ?>"><strong><?= h($a['name']) ?></strong></a> <span class="muted small"><?= h(ACCOUNT_KINDS[$a['kind']]) ?></span></td>
        <td class="r num <?= $a['balance'] < 0 ? 'neg' : '' ?>"><strong><?= money($a['balance']) ?></strong></td>
        <td class="small <?= $stale($a['set_on']) ? 'neg' : 'muted' ?>"><?= $a['set_on'] ? h(date('j M Y', strtotime($a['set_on']))) . ($stale($a['set_on']) ? ' · check it' : '') : 'never' ?></td>
        <td><?= form_open('account_set', 'inline setbal') ?><input type="hidden" name="id" value="<?= $id ?>"><input type="hidden" name="d" value="<?= today() ?>">
          <label class="sr-only" for="sb<?= $id ?>">New balance for <?= h($a['name']) ?></label><input type="number" id="sb<?= $id ?>" name="amount" step="0.01" placeholder="<?= number_format($a['balance'], 0, '.', '') ?>" required inputmode="decimal">
          <button class="btn small">Set</button></form></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
    <tfoot><tr class="sum"><td>Total</td><td class="r num"><?= money($total) ?></td><td colspan="2"></td></tr></tfoot>
  </table></div>
  <p class="muted small">Balances move with the income, costs and debt payments you record against an account, and with money you move between accounts. “Set” corrects an account to what it really holds today. Click an account name to see its activity.</p>
  <?php endif; ?>
</section>

<?php if ($selAcct): $act = account_activity((int)$selAcct['id']); ?>
<details class="card fold">
  <summary><h3><?= h($selAcct['name']) ?>: activity</h3><span class="num"><?= money($selAcct['balance']) ?></span></summary>
  <?php if (!$act): ?><p class="empty">Nothing recorded for this account yet. Choose it as the account when you add income, costs or debt payments.</p><?php else: ?>
  <div class="tablewrap"><table>
    <thead><tr><th>Date</th><th>What</th><th>Details</th><th class="r">Amount</th></tr></thead>
    <tbody><?php foreach ($act as $r): $sign = in_array($r['what'], ['income', 'in'], true) ? '+' : (in_array($r['what'], ['expense', 'loan', 'out', 'lent'], true) ? '−' : '='); ?>
      <tr><td class="num"><?= h($r['d']) ?></td><td><?= h($WHAT[$r['what']] ?? $r['what']) ?></td>
        <td><?= $r['other'] ? ($r['what'] === 'out' ? 'to ' : 'from ') . h($r['other']) . ($r['note'] !== '' ? ' · ' : '') : '' ?><?= h((string)$r['note']) ?></td>
        <td class="r num <?= $sign === '+' ? 'pos' : ($sign === '−' ? 'neg' : '') ?>"><?= $sign === '=' ? '= ' : $sign ?><?= money((float)$r['amount']) ?></td></tr>
    <?php endforeach; ?></tbody>
  </table></div>
  <?php endif; ?>
  <?php if ($transfers): ?>
    <h3>Recent money moved between accounts</h3>
    <div class="tablewrap"><table>
      <thead><tr><th>Date</th><th>From</th><th>To</th><th class="r">Amount</th><th>Note</th><th></th></tr></thead>
      <tbody><?php foreach ($transfers as $t): ?>
        <tr><td class="num"><?= h($t['d']) ?></td><td><?= h($t['from_name']) ?></td><td><?= h($t['to_name']) ?></td><td class="r num"><?= money((float)$t['amount']) ?></td><td><?= h($t['note']) ?></td><td><?= delete_button('transfer_delete', (int)$t['id'], 'transfer') ?></td></tr>
      <?php endforeach; ?></tbody>
    </table></div>
  <?php endif; ?>
  <div class="row wrap"><?= modal_button('m-account-edit', 'Rename or remove ' . $selAcct['name'], 'btn small') ?></div>
</details>
<?= modal('m-account-edit', 'Rename or remove ' . $selAcct['name'],
    form_open('account_update', 'stack') . '<input type="hidden" name="id" value="' . (int)$selAcct['id'] . '">'
    . '<div class="row"><div class="field"><label for="un">Name</label><input id="un" name="name" value="' . h($selAcct['name']) . '" required maxlength="60"></div>'
    . '<div class="field"><label for="uk">Type</label><select id="uk" name="kind">' . options(ACCOUNT_KINDS, $selAcct['kind'], true) . '</select></div></div>'
    . '<button class="btn primary">Save</button></form>'
    . '<hr>' . delete_button('account_delete', (int)$selAcct['id'], 'account')
    . '<p class="muted small">Removing an account keeps your income, costs and debt payments; they just no longer count toward an account.</p>') ?>
<?php endif; ?>

<?php
$names = ''; foreach (ACCOUNT_SUGGESTIONS as $s) $names .= '<option value="' . h($s) . '">';
echo modal('m-account', 'Add an account',
    form_open('account_add', 'stack')
    . '<div class="field"><label for="an">Name</label><input id="an" name="name" required maxlength="60" list="acct-names" placeholder="e.g. BRAC Bank, bKash, Cash"></div>'
    . '<datalist id="acct-names">' . $names . '</datalist>'
    . '<div class="row"><div class="field"><label for="ak">Type</label><select id="ak" name="kind">' . options(ACCOUNT_KINDS, 'bank', true) . '</select></div>'
    . '<div class="field"><label for="aa">Has now (৳)</label><input type="number" id="aa" name="amount" step="0.01" inputmode="decimal" placeholder="0"></div></div>'
    . '<input type="hidden" name="d" value="' . today() . '"><button class="btn primary">Add account</button></form>');
if (count($accts) >= 2) echo modal('m-transfer', 'Move money between accounts',
    form_open('transfer_add', 'stack')
    . '<div class="row"><div class="field"><label for="tf">From</label><select id="tf" name="from_id" required>' . account_options(null, 'Choose') . '</select></div>'
    . '<div class="field"><label for="tt">To</label><select id="tt" name="to_id" required>' . account_options(null, 'Choose') . '</select></div></div>'
    . '<div class="row"><div class="field"><label for="ta">Amount (৳)</label><input type="number" id="ta" name="amount" min="0.01" step="0.01" required inputmode="decimal"></div>'
    . '<div class="field"><label for="td">Date</label><input type="date" id="td" name="d" value="' . today() . '" required></div></div>'
    . '<div class="field"><label for="tn">Note (optional)</label><input id="tn" name="note" maxlength="200" placeholder="e.g. ATM withdrawal, cash-in"></div>'
    . '<button class="btn primary">Move money</button></form>'
    . '<p class="muted small">For example: cash taken out of BRAC Bank, or money sent from the bank to bKash. Fees: record them as a cost from that account.</p>');
