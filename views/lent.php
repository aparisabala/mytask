<?php
/* Debts → Lent out: money you lent to others, what should come back and when. Open ones count in the debt-free date. */
$rows = lendings();
$open = array_values(array_filter($rows, fn($l) => $l['returned_on'] === null));
$done = array_values(array_filter($rows, fn($l) => $l['returned_on'] !== null));
$expected = array_sum(array_column($open, 'expected'));
$hasAccounts = (bool)val('SELECT COUNT(*) FROM accounts WHERE active = 1');
$when = fn(int $d) => $d < 0 ? abs($d) . ' day' . (abs($d) === 1 ? '' : 's') . ' late' : ($d === 0 ? 'today' : 'in ' . $d . ' day' . ($d === 1 ? '' : 's'));
?>
<section class="card">
  <div class="card-head">
    <h3>Others owe you<?= $open ? ': ' . money($expected) : '' ?></h3>
    <?= modal_button('m-lend', '+ Money I lent', 'btn small primary') ?>
  </div>
  <?php if (!$open): ?>
    <p class="empty">Nothing lent out. When you lend money, add it with the return date and any interest. What you expect back then counts toward paying your own debts.</p>
  <?php else: ?>
  <div class="tablewrap"><table class="pay">
    <thead><tr><th>Who</th><th class="r">Lent</th><th>Interest</th><th class="r">Comes back</th><th>Return date</th><th></th></tr></thead>
    <tbody><?php foreach ($open as $l): $id = (int)$l['id']; ?>
      <tr><td><strong><?= h($l['borrower']) ?></strong><?= $l['note'] !== '' ? '<br><span class="muted small">' . h($l['note']) . '</span>' : '' ?></td>
        <td class="r num"><?= money((float)$l['amount']) ?><br><span class="muted small"><?= h(date('j M Y', strtotime($l['lent_on']))) ?><?= $l['account'] ? ' · from ' . h($l['account']) : '' ?></span></td>
        <td class="small"><?= (float)$l['rate'] > 0 ? rtrim(rtrim(number_format((float)$l['rate'], 2), '0'), '.') . '% a month' : 'none' ?></td>
        <td class="r num"><strong><?= money($l['expected']) ?></strong></td>
        <td><?= h(date('j M Y', strtotime($l['due']))) ?><br><span class="pill <?= $l['days'] < 0 ? 'bad' : ($l['days'] <= 10 ? 'warn' : '') ?>"><?= h($when($l['days'])) ?></span></td>
        <td class="r"><span class="btns"><?= modal_button("m-back-$id", 'Got it back', 'btn small primary') ?><?= delete_button('lend_delete', $id, 'entry') ?></span></td></tr>
    <?php endforeach; ?></tbody>
  </table></div>
  <p class="muted small">Interest is simple: amount × monthly rate × months until the return date. Until you mark it returned, “Comes back” counts as possible income in the return month (the Slow scenario assumes it’s 2 months late and 25% less).</p>
  <?php endif; ?>
  <?php if ($done): ?>
    <details class="edit"><summary>Returned (<?= count($done) ?>)</summary>
      <div class="tablewrap"><table><tbody><?php foreach ($done as $l): ?>
        <tr><td><?= h($l['borrower']) ?></td><td class="r num"><?= money((float)$l['amount']) ?> lent</td><td class="r num"><?= money((float)$l['returned_amount']) ?> back</td><td class="small muted"><?= h(date('j M Y', strtotime($l['returned_on']))) ?></td><td><?= delete_button('lend_delete', (int)$l['id'], 'entry') ?></td></tr>
      <?php endforeach; ?></tbody></table></div>
    </details>
  <?php endif; ?>
</section>

<?php
foreach ($open as $l) {
    $id = (int)$l['id'];
    echo modal("m-back-$id", $l['borrower'] . ' paid you back',
        form_open('lend_returned', 'stack') . "<input type='hidden' name='id' value='$id'>"
        . '<div class="row"><div class="field"><label for="ba' . $id . '">Amount you got (৳)</label><input type="number" id="ba' . $id . '" name="amount" min="0.01" step="0.01" value="' . number_format($l['expected'], 2, '.', '') . '" required></div>'
        . '<div class="field"><label for="bd' . $id . '">Date</label><input type="date" id="bd' . $id . '" name="d" value="' . today() . '" required></div></div>'
        . ($hasAccounts ? '<div class="field"><label for="bc' . $id . '">Into account</label><select id="bc' . $id . '" name="account_id">' . account_options(null, '— not tracked') . '</select></div>' : '')
        . '<button class="btn primary">Save</button></form>'
        . '<p class="muted small">It’s added to this month’s income as “Money returned to me”.</p><hr>'
        . '<h3>Not yet? Change the return date</h3>'
        . form_open('lend_due', 'inline') . "<input type='hidden' name='id' value='$id'>"
        . '<label class="sr-only" for="bn' . $id . '">New return date</label><input type="date" id="bn' . $id . '" name="due" value="' . h($l['due']) . '" min="' . h($l['lent_on']) . '" required>'
        . '<button class="btn">Change date</button></form>');
}
echo modal('m-lend', 'Money I lent',
    form_open('lend_add', 'stack')
    . '<div class="row"><div class="field"><label for="lb">To whom</label><input id="lb" name="borrower" required maxlength="100" placeholder="Name"></div>'
    . '<div class="field"><label for="la">Amount (৳)</label><input type="number" id="la" name="amount" min="1" step="0.01" required inputmode="decimal"></div></div>'
    . '<div class="row"><div class="field"><label for="lr">Interest (% per month, optional)</label><input type="number" id="lr" name="rate" min="0" max="100" step="0.01" placeholder="0"></div>'
    . ($hasAccounts ? '<div class="field"><label for="lc">From account</label><select id="lc" name="account_id">' . account_options(null, '— not tracked') . '</select></div>' : '') . '</div>'
    . '<div class="row"><div class="field"><label for="lo">Lent on</label><input type="date" id="lo" name="lent_on" value="' . today() . '" required></div>'
    . '<div class="field"><label for="ld2">Agreed return date</label><input type="date" id="ld2" name="due" required></div></div>'
    . '<div class="field"><label for="ln2">Note (optional)</label><input id="ln2" name="note" maxlength="200" placeholder="e.g. for hospital bill"></div>'
    . '<button class="btn primary">Save</button></form>'
    . '<p class="muted small">What comes back is added to your plan in the return month, so it moves your debt-free date.</p>');
