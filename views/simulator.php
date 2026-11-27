<?php
$sc = (string)setting('scenario', 'base');
[$p, $res, $s] = run_sim($sc);
$debt = [0 => null]; $inc = [];
foreach ($res['rows'] as $m => $r) { $debt[$m] = $r['debt']; $inc[$m] = $r['inc']; }
unset($debt[0]);
$nLoans = (int)val('SELECT COUNT(*) FROM loans');
?>
<section class="card">
  <div class="card-head">
    <p class="muted small">If things go as planned: your debts (from above), your income plan and your living costs. Scenario: <strong><?= h(SCENARIOS[$sc]) ?></strong><?= $p['neg'] ? ' · assumes lenders lower the rate to ' . h($p['rate2']) . '%/mo from month ' . (int)$p['negM'] : '' ?>.</p>
    <?= modal_button('m-sim', 'Change assumptions', 'btn small') ?>
  </div>
    <div class="tiles three">
      <?= tile('Debt-free', $p['debt'] <= 0 ? 'No debt' : ($s['free'] ? 'Month ' . $s['free'] : 'Not in 36 mo'), $p['debt'] <= 0 ? 'nothing on the Debts page' : ($s['free'] ? h(month_label($s['free'])) : ''), $s['free'] ? 'good' : 'bad') ?>
      <?= tile('Peak debt', money($s['peak'])) ?>
      <?= tile('Debt starts falling', $s['turn'] ? 'Month ' . $s['turn'] : '—') ?>
      <?= tile('Interest paid', money($s['interest'])) ?>
      <?= tile('Saved by M36', money($s['saved']), 'if costs stay flat') ?>
      <?= tile(fx('$5,000') . ' month',$s['five'] ? 'Month ' . $s['five'] : 'Not yet') ?>
    </div>
    <?= svg_chart([
        ['name' => 'Monthly income', 'color' => 'var(--accent)', 'data' => $inc],
        ['name' => 'Debt remaining', 'color' => 'var(--debt)', 'dash' => true, 'data' => $debt],
    ], 36, ['ref' => [usd(5000), fx('$5,000') . ' goal'], 'label' => 'Projected income and debt over 36 months']) ?>
    <details><summary>Show the table</summary>
      <div class="tablewrap tall"><table>
        <thead><tr><th>Month</th><th class="r">Income</th><th class="r">Living</th><th class="r">Interest</th><th class="r">To debt</th><th class="r">Debt left</th><th class="r">Savings</th></tr></thead>
        <tbody><?php foreach ($res['rows'] as $m => $r): ?>
          <tr><td><?= $m ?> · <?= h(month_label($m)) ?></td><td class="r num"><?= money($r['inc']) ?></td><td class="r num"><?= money($r['exp']) ?></td><td class="r num"><?= money($r['interest']) ?></td><td class="r num"><?= money($r['toDebt']) ?></td><td class="r num"><?= money($r['debt']) ?></td><td class="r num"><?= money($r['buf'] + $r['save']) ?></td></tr>
        <?php endforeach; ?></tbody>
      </table></div>
    </details>
  </section>

<?php ob_start(); ?>
    <?= form_open('sim_save', 'stack') ?>
      <div class="fromsheet">
        <div><span class="eyebrow">Debt at plan start</span><span class="num"><?= money($p['debt']) ?></span></div>
        <div><span class="eyebrow">Average rate</span><span class="num"><?= $p['debt'] > 0 ? rtrim(rtrim(number_format($p['rate'], 2), '0'), '.') . '%/mo' : '—' ?></span></div>
        <p class="muted small"><?= $nLoans ? 'From your ' . $nLoans . ' debt' . ($nLoans === 1 ? '' : 's') . ' on the Debts list above. Change them there.' : 'No debts on the Debts list above yet, so the model starts at zero. Add your debts there.' ?></p>
      </div>
      <div class="row">
        <div class="field"><label for="sf">Family (৳/mo)</label><input type="number" id="sf" name="family" min="0" step="1" value="<?= h($p['family']) ?>" required></div>
        <div class="field"><label for="sp">Your own costs (৳/mo)</label><input type="number" id="sp" name="personal" min="0" step="1" value="<?= h($p['personal']) ?>" required></div>
      </div>
      <label class="check"><input type="checkbox" name="negotiate" value="1"<?= $p['neg'] ? ' checked' : '' ?>> Lenders agree to lower interest (what if)</label>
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
<?php echo modal('m-sim', 'Change assumptions', (string)ob_get_clean()); ?>
