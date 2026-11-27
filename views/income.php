<?php
/* Income plan: what you expect to earn each month. Fixed (every month), extra (one month), future (expected later). */
$months = income_plan_months();
$lines = all("SELECT * FROM income_plan ORDER BY FIELD(kind, 'fixed', 'future', 'extra'), from_month, id");
$cm = current_month();
$started = month_of_date(today()) >= 1;
$year = max(1, min(3, (int)($_GET['y'] ?? ceil($cm / 12))));
$first = ($year - 1) * 12 + 1;
$yearTotal = 0.0; foreach (range($first, $first + 11) as $m) $yearTotal += $months[$m]['total'];
$firstFuture = null; foreach ($months as $m => $r) if ($r['future'] > 0) { $firstFuture = $m; break; }
$actual = [];
for ($m = $first; $m <= $first + 11; $m++) $actual[$m] = ($m <= $cm && ($started || $m === 1)) ? month_actuals($m)['income'] : null;
$KIND_NOTE = [
    'fixed' => 'Same amount every month: salary, a retainer, rent you receive.',
    'extra' => 'A one-off amount in one month: a bonus, a project payment, a sale.',
    'future' => 'Income you expect to start later and aren’t sure of yet: a contract you’re applying for, a new client.',
];
$range = function (array $r): string {
    $f = month_label(plan_month_of_ym($r['from_month']));
    if ($r['kind'] === 'extra') return 'in ' . $f;
    return 'from ' . $f . ($r['to_month'] ? ' until ' . month_label(plan_month_of_ym($r['to_month'])) : ' on');
};
?>
<section class="card">
  <div class="card-head">
    <h3>What you expect to earn</h3>
    <?= modal_button('m-income', '+ Planned income', 'btn small primary') ?>
  </div>
  <?php if (!$lines): ?>
    <p class="empty">No income planned yet, so every target is <?= money(0) ?>. Add your fixed income first (salary, retainer), then any extra or future income.</p>
  <?php else: ?>
  <div class="tablewrap"><table>
    <thead><tr><th>Type</th><th>Source</th><th>When</th><th class="r">Amount</th><th></th></tr></thead>
    <tbody><?php foreach ($lines as $r): ?>
      <tr><td><span class="pill <?= $r['kind'] === 'fixed' ? 'in' : ($r['kind'] === 'future' ? 'warn' : '') ?>"><?= INCOME_KINDS[$r['kind']] ?></span></td>
        <td><?= h($r['source']) ?><?= $r['category'] !== '' ? ' <span class="muted small">· ' . h($r['category']) . '</span>' : '' ?><?= $r['note'] !== '' ? '<br><span class="muted small">' . h($r['note']) . '</span>' : '' ?></td>
        <td class="small"><?= h($range($r)) ?></td>
        <td class="r num"><?= money((float)$r['amount']) ?><?= $r['kind'] !== 'extra' ? '<span class="muted small">/mo</span>' : '' ?></td>
        <td><?= delete_button('income_plan_delete', (int)$r['id'], 'income line') ?></td></tr>
    <?php endforeach; ?></tbody>
  </table></div>
  <?php endif; ?>
  <p class="muted small">Every income target in the app comes from here. Nothing planned means a target of <?= money(0) ?>.</p>
</section>
<section class="card">
  <div class="card-head">
    <h3>Planned vs actual · Year <?= $year ?></h3>
    <form method="get" class="inline">
      <input type="hidden" name="p" value="money">
      <label for="iy" class="sr-only">Year</label>
      <select id="iy" name="y" data-autosubmit><?php for ($y = 1; $y <= 3; $y++): ?><option value="<?= $y ?>"<?= $y === $year ? ' selected' : '' ?>>Year <?= $y ?> · <?= h(month_label($y * 12 - 11)) ?>–<?= h(month_label($y * 12)) ?></option><?php endfor; ?></select>
      <noscript><button class="btn small">Show</button></noscript>
    </form>
  </div>
  <div class="tablewrap"><table class="sheet">
    <thead><tr><th>Month</th><th class="r">Fixed</th><th class="r">Extra</th><th class="r">Future</th><th class="r">Planned</th><th class="r">Actual</th><th class="r">Difference</th></tr></thead>
    <tbody>
    <?php $sum = ['fixed' => 0, 'extra' => 0, 'future' => 0, 'total' => 0]; $actSum = 0.0;
    for ($m = $first; $m <= $first + 11; $m++): $r = $months[$m]; foreach ($sum as $k => $_) $sum[$k] += $r[$k]; $a = $actual[$m]; if ($a !== null) $actSum += $a; ?>
      <tr<?= $m === $cm ? ' class="cur"' : '' ?>><td><?= $m ?> · <?= h(month_label($m)) ?></td>
        <td class="r num"><?= $r['fixed'] ? money($r['fixed']) : '<span class="muted">—</span>' ?></td>
        <td class="r num"><?= $r['extra'] ? money($r['extra']) : '<span class="muted">—</span>' ?></td>
        <td class="r num"><?= $r['future'] ? money($r['future']) : '<span class="muted">—</span>' ?></td>
        <td class="r num"><strong><?= money($r['total']) ?></strong></td>
        <td class="r num"><?= $a === null ? '<span class="muted">—</span>' : money($a) ?></td>
        <td class="r num <?= $a === null ? '' : ($a >= $r['total'] ? 'pos' : 'neg') ?>"><?= $a === null ? '' : money($a - $r['total'], true) ?></td></tr>
    <?php endfor; ?>
    </tbody>
    <tfoot><tr class="sum"><td>Year <?= $year ?></td><td class="r num"><?= money($sum['fixed']) ?></td><td class="r num"><?= money($sum['extra']) ?></td><td class="r num"><?= money($sum['future']) ?></td><td class="r num"><?= money($sum['total']) ?></td><td class="r num"><?= money($actSum) ?></td><td></td></tr></tfoot>
  </table></div>
  <p class="muted small">Actual comes from Money. Future income is counted in “Planned”; the Simulator’s Slow scenario delays it 2 months and lowers it 25%.</p>
</section>

<?php
$kindRadios = '';
foreach (INCOME_KINDS as $k => $lab) $kindRadios .= '<label><input type="radio" name="kind" value="' . $k . '"' . ($k === 'fixed' ? ' checked' : '') . '><span>' . $lab . '</span></label>';
$kindNotes = '';
foreach ($KIND_NOTE as $k => $t) $kindNotes .= '<li><b>' . INCOME_KINDS[$k] . ':</b> ' . h($t) . '</li>';
echo modal('m-income', 'Add planned income',
    form_open('income_plan_add', 'stack')
    . '<fieldset class="seg"><legend>Type</legend>' . $kindRadios . '</fieldset>'
    . '<ul class="muted small kinds">' . $kindNotes . '</ul>'
    . '<div class="row"><div class="field"><label for="is">Source</label><input id="is" name="source" required maxlength="100" placeholder="e.g. Office salary, Client X"></div>'
    . '<div class="field"><label for="ic">Category</label><select id="ic" name="category">' . options(INCOME_CATS, 'Main contract') . '</select></div></div>'
    . '<div class="field"><label for="ia">Amount (৳ per month; for extra, the one-off amount)</label><input type="number" id="ia" name="amount" min="1" step="1" required inputmode="decimal"></div>'
    . '<div class="row"><div class="field"><label for="if">From (or the month, for extra)</label><input type="month" id="if" name="from_month" value="' . h(month_start($cm)->format('Y-m')) . '" required></div>'
    . '<div class="field"><label for="it">Until (optional)</label><input type="month" id="it" name="to_month"></div></div>'
    . '<div class="field"><label for="in">Note (optional)</label><input id="in" name="note" maxlength="200" placeholder="e.g. paid on the 5th"></div>'
    . '<button class="btn primary">Add to plan</button></form>'
    . '<p class="muted small">Leave “Until” empty if it continues to the end of the plan. “Until” is ignored for extra income.</p>');
