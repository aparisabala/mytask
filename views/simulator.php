<?php
$sc = (string)setting('scenario', 'base');
[$p, $res, $s] = run_sim($sc);
$debt = [0 => null]; $inc = [];
foreach ($res['rows'] as $m => $r) { $debt[$m] = $r['debt']; $inc[$m] = $r['inc']; }
unset($debt[0]);
$real = total_debt();
?>
<section class="page-head">
  <p class="eyebrow">Simulator</p>
  <h1>When does the debt hit zero?</h1>
  <p class="muted">Change the numbers to see how much each lever matters. The model keeps a small buffer first and lets you keep a peace allowance once you earn above <?= money((float)setting('allowance_threshold', 1000)) ?>.</p>
</section>

<div class="grid2 sim">
  <section class="card">
    <?= form_open('sim_save', 'stack') ?>
      <div class="field"><label for="sd">Total debt ($)</label><input type="number" id="sd" name="sim_debt" min="0" step="1" value="<?= h($p['debt']) ?>" required></div>
      <div class="row">
        <div class="field"><label for="sr">Interest now (%/mo)</label><input type="number" id="sr" name="rate" min="0" max="100" step="0.01" value="<?= h($p['rate']) ?>" required></div>
        <div class="field"><label for="sf">Family ($/mo)</label><input type="number" id="sf" name="family" min="0" step="1" value="<?= h($p['family']) ?>" required></div>
      </div>
      <div class="field"><label for="sp">Your own costs ($/mo)</label><input type="number" id="sp" name="personal" min="0" step="1" value="<?= h($p['personal']) ?>" required></div>
      <label class="check"><input type="checkbox" name="negotiate" value="1"<?= $p['neg'] ? ' checked' : '' ?>> Lenders agree to lower interest</label>
      <div class="row">
        <div class="field"><label for="sr2">New rate (%/mo)</label><input type="number" id="sr2" name="rate2" min="0" max="100" step="0.01" value="<?= h($p['rate2']) ?>" required></div>
        <div class="field"><label for="snm">From month</label><input type="number" id="snm" name="neg_month" min="1" max="36" value="<?= h($p['negM']) ?>" required></div>
      </div>
      <fieldset class="seg"><legend>Income scenario</legend>
        <?php foreach (SCENARIOS as $k => $lab): ?><label><input type="radio" name="scenario" value="<?= $k ?>"<?= $k === $sc ? ' checked' : '' ?>><span><?= $lab ?></span></label><?php endforeach; ?>
      </fieldset>
      <p class="muted small"><?= h(SCENARIO_NOTES[$sc] ?? '') ?></p>
      <button class="btn primary">Update</button>
    </form>
    <?php if ($real !== null): ?>
      <?= form_open('sim_from_loans', 'stack') ?><button class="btn">Use my real loans (<?= money($real) ?>)</button></form>
    <?php endif; ?>
  </section>

  <section class="card">
    <div class="tiles three">
      <?= tile('Debt-free', $s['free'] ? 'Month ' . $s['free'] : 'Not in 36 mo', $s['free'] ? h(month_label($s['free'])) : '', $s['free'] ? 'good' : 'bad') ?>
      <?= tile('Peak debt', money($s['peak'])) ?>
      <?= tile('Debt starts falling', $s['turn'] ? 'Month ' . $s['turn'] : '—') ?>
      <?= tile('Interest paid', money($s['interest'])) ?>
      <?= tile('Saved by M36', money($s['saved']), 'if costs stay flat') ?>
      <?= tile('$5,000 month', $s['five'] ? 'Month ' . $s['five'] : 'Not yet') ?>
    </div>
    <?= svg_chart([
        ['name' => 'Monthly income', 'color' => 'var(--accent)', 'data' => $inc],
        ['name' => 'Debt remaining', 'color' => 'var(--debt)', 'dash' => true, 'data' => $debt],
    ], 36, ['ref' => [5000, '$5,000 goal'], 'label' => 'Projected income and debt over 36 months']) ?>
    <details><summary>Show the table</summary>
      <div class="tablewrap tall"><table>
        <thead><tr><th>Month</th><th class="r">Income</th><th class="r">Living</th><th class="r">Interest</th><th class="r">To debt</th><th class="r">Debt left</th><th class="r">Savings</th></tr></thead>
        <tbody><?php foreach ($res['rows'] as $m => $r): ?>
          <tr><td><?= $m ?> · <?= h(month_label($m)) ?></td><td class="r num"><?= money($r['inc']) ?></td><td class="r num"><?= money($r['exp']) ?></td><td class="r num"><?= money($r['interest']) ?></td><td class="r num"><?= money($r['toDebt']) ?></td><td class="r num"><?= money($r['debt']) ?></td><td class="r num"><?= money($r['buf'] + $r['save']) ?></td></tr>
        <?php endforeach; ?></tbody>
      </table></div>
    </details>
  </section>
</div>
