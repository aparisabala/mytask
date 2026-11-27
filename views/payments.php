<?php
/* Payment dates: due dates to keep track of, with one email reminder each (default 10 days before). */
$open = pay_open(90);
$overdue = array_values(array_filter($open, fn($o) => $o['days'] < 0));
$soon = array_values(array_filter($open, fn($o) => $o['days'] >= 0 && $o['days'] <= REMIND_DAYS_DEFAULT));
$soonTotal = array_sum(array_map(fn($o) => (float)($o['payment']['amount'] ?? 0), $soon));
$next = null; foreach ($open as $o) if ($o['days'] >= 0) { $next = $o; break; }
$recentPaid = array_values(array_filter(pay_schedule(date('Y-m-d', strtotime('-60 days')), date('Y-m-d', strtotime('+90 days'))), fn($o) => $o['paid']));
$payments = all('SELECT p.*, l.lender FROM payments p LEFT JOIN loans l ON l.id = p.loan_id ORDER BY p.due, p.id');
$loans = all('SELECT id, lender FROM loans ORDER BY lender');
$mailOn = smtp_ready();
$mailErr = (string)setting('reminders_error', '');
$when = function (int $days): string {
    if ($days < 0) return abs($days) . ' day' . (abs($days) === 1 ? '' : 's') . ' late';
    if ($days === 0) return 'today';
    if ($days === 1) return 'tomorrow';
    return 'in ' . $days . ' days';
};
$row = function (array $o, bool $paid = false) use ($when, $mailOn): string {
    $p = $o['payment']; $tone = $paid ? '' : ($o['days'] < 0 ? 'bad' : ($o['days'] <= 3 ? 'bad' : ($o['days'] <= REMIND_DAYS_DEFAULT ? 'warn' : '')));
    $btn = form_open('payment_paid', 'inline') . "<input type='hidden' name='id' value='" . (int)$p['id'] . "'><input type='hidden' name='due' value='" . h($o['due']) . "'>"
        . ($paid ? "<input type='hidden' name='undo' value='1'><button class='btn small'>Undo</button>" : "<button class='btn small primary'>Mark paid</button>") . '</form>';
    return "<tr><td class='num'>" . h(date('D j M Y', strtotime($o['due']))) . "</td>"
        . "<td>" . h($p['title']) . ($p['lender'] ? " <span class='muted small'>· debt: " . h($p['lender']) . '</span>' : '') . ($p['note'] !== '' ? "<br><span class='muted small'>" . h($p['note']) . '</span>' : '') . '</td>'
        . "<td class='r num'>" . ($p['amount'] !== null ? money((float)$p['amount']) : '—') . '</td>'
        . "<td>" . ($paid ? "<span class='pill ok'>Paid</span>" : "<span class='pill $tone'>" . h($when($o['days'])) . '</span>') . '</td>'
        . "<td class='small muted'>" . ($paid ? '' : ($o['reminded'] ? 'Reminder sent'
            : ($o['days'] > (int)$p['remind_days'] ? 'Email on ' . date('j M', strtotime($o['due'] . ' -' . (int)$p['remind_days'] . ' days'))
            : ($o['days'] < 0 ? '' : ($mailOn ? 'Sending today' : 'Email off'))))) . '</td>'
        . "<td class='r'>$btn</td></tr>";
};
?>
<?php if (!$mailOn): ?>
  <p class="note">Email reminders are off until you set up an email account in <a href="?p=settings#email">Settings → Email reminders</a>. Dates are still tracked here.</p>
<?php elseif ($mailErr !== ''): ?>
  <p class="note err">The last reminder email failed (<?= h($mailErr) ?>). Check <a href="?p=settings#email">Settings → Email reminders</a>.</p>
<?php endif; ?>

<section class="card">
  <div class="card-head">
    <h3>Coming up and late</h3>
    <?= modal_button('m-payment', '+ Payment date', 'btn small primary') ?>
  </div>
  <?php if (!$open): ?>
    <p class="empty">Nothing unpaid in the next 90 days. Add every date you must pay something: debt instalments, rent, bills, fees. You get an email <?= REMIND_DAYS_DEFAULT ?> days before each.</p>
  <?php else: ?>
    <div class="tablewrap"><table class="pay">
      <thead><tr><th>Due</th><th>What</th><th class="r">Amount</th><th>When</th><th>Reminder</th><th></th></tr></thead>
      <tbody><?php foreach ($open as $o) echo $row($o); ?></tbody>
    </table></div>
    <p class="muted small">The next 90 days, plus anything unpaid from the last <?= OVERDUE_LOOKBACK_DAYS ?> days. One email per date, <?= REMIND_DAYS_DEFAULT ?> days before (or what you set for that payment).</p>
  <?php endif; ?>
</section>

<?php if ($recentPaid || $payments): ?>
<details class="card fold">
  <summary><h3>Paid recently and all payment dates</h3><span class="muted small"><?= count($payments) ?> set up</span></summary>
  <?php if ($recentPaid): ?>
    <div class="tablewrap"><table class="pay"><tbody><?php foreach (array_reverse($recentPaid) as $o) echo $row($o, true); ?></tbody></table></div>
  <?php endif; ?>
  <?php if ($payments): ?>
  <div class="tablewrap"><table>
    <thead><tr><th>What</th><th>Repeats</th><th>From</th><th class="r">Amount</th><th>Email</th><th></th></tr></thead>
    <tbody><?php foreach ($payments as $p): ?>
      <tr><td><?= h($p['title']) ?><?= $p['lender'] ? ' <span class="muted small">· ' . h($p['lender']) . '</span>' : '' ?></td>
        <td><?= h(PAY_REPEATS[$p['repeat_kind']]) ?><?= $p['repeat_kind'] === 'monthly' ? ' <span class="muted small">on day ' . (int)date('j', strtotime($p['due'])) . '</span>' : '' ?></td>
        <td class="num"><?= h($p['due']) ?></td>
        <td class="r num"><?= $p['amount'] !== null ? money((float)$p['amount']) : '—' ?></td>
        <td class="small"><?= (int)$p['remind_days'] ?> days before</td>
        <td><?= delete_button('payment_delete', (int)$p['id'], 'payment date') ?></td></tr>
    <?php endforeach; ?></tbody>
  </table></div>
  <?php endif; ?>
</details>
<?php endif; ?>

<?php
$loanOpts = '';
foreach ($loans as $l) $loanOpts .= '<option value="' . (int)$l['id'] . '">' . h($l['lender']) . '</option>';
echo modal('m-payment', 'Add a payment date',
    form_open('payment_add', 'stack')
    . '<div class="field"><label for="pt">What</label><input id="pt" name="title" required maxlength="100" placeholder="e.g. Uncle loan instalment, House rent"></div>'
    . '<div class="row"><div class="field"><label for="pa">Amount (৳, optional)</label><input type="number" id="pa" name="amount" min="1" step="1" inputmode="decimal"></div>'
    . '<div class="field"><label for="pd">Due date (first one)</label><input type="date" id="pd" name="due" value="' . today() . '" required></div></div>'
    . '<div class="row"><div class="field"><label for="pr">Repeats</label><select id="pr" name="repeat_kind">' . options(PAY_REPEATS, 'monthly', true) . '</select></div>'
    . '<div class="field"><label for="pm">Email me (days before)</label><input type="number" id="pm" name="remind_days" min="0" max="60" value="' . REMIND_DAYS_DEFAULT . '" required></div></div>'
    . ($loans ? '<div class="field"><label for="pl">For a debt (optional)</label><select id="pl" name="loan_id"><option value="0">—</option>' . $loanOpts . '</select></div>' : '')
    . '<div class="field"><label for="pn">Note (optional)</label><input id="pn" name="note" maxlength="200" placeholder="e.g. pay by bKash to 01…"></div>'
    . '<button class="btn primary">Add</button></form>'
    . '<p class="muted small">Monthly on the 31st falls on the last day in shorter months. “0 days before” emails on the due date.</p>');
