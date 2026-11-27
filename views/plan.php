<?php
$m = (int)($_GET['m'] ?? current_month());
$m = max(1, min(36, $m));
$month = one('SELECT * FROM months WHERE m = ?', [$m]);
$phase = phase_of($m);
$tasks = all('SELECT * FROM tasks WHERE m = ? ORDER BY sort, id', [$m]);
$counts = task_counts();
$review = one('SELECT * FROM reviews WHERE m = ?', [$m]) ?? ['note' => '', 'mood' => null];
$act = month_actuals($m);
[, $res] = run_sim('base');
$model = $res['rows'][$m];
$target = (float)$month['base_income'];
$cur = current_month();
$allN = array_sum(array_column($counts, 0));
$allD = array_sum(array_column($counts, 1));
?>
<section class="page-head">
  <p class="eyebrow">Work plan · 36 months</p>
  <h1>Month by month</h1>
  <div class="overall"><span class="muted small">All tasks</span><?= progress($allD, $allN) ?><span class="num small"><?= $allD ?> / <?= $allN ?></span></div>
</section>

<nav class="chips" aria-label="Months">
<?php for ($i = 1; $i <= 36; $i++):
    if ($i % 12 === 1) echo '<span class="year">Year ' . (int)ceil($i / 12) . '</span>';
    [$n, $d] = $counts[$i] ?? [0, 0]; ?>
  <a class="chip<?= $i === $cur ? ' now' : '' ?>" href="?p=plan&amp;m=<?= $i ?>"<?= $i === $m ? ' aria-current="page"' : '' ?> title="<?= h(month_label($i)) ?>"><?= $i ?><span class="fill"><i style="width:<?= $n ? round($d / $n * 100) : 0 ?>%"></i></span></a>
<?php endfor; ?>
</nav>
<p class="muted small">Bar under each month: tasks done. Outlined: the current month.</p>

<div class="grid2 wide-left">
  <section class="card">
    <p class="tag">Phase <?= (int)$phase['id'] ?> · <?= h($phase['name']) ?></p>
    <p class="eyebrow">Month <?= $m ?> · <?= h(month_label($m)) ?></p>
    <h2><?= h($month['title']) ?></h2>
    <ul class="tasks"><?php foreach ($tasks as $t) echo task_row($t, true); ?></ul>
    <?= form_open('task_add', 'inline') ?>
      <input type="hidden" name="m" value="<?= $m ?>">
      <label class="sr-only" for="newtask">New task</label>
      <input id="newtask" name="text" placeholder="Add your own task for this month" maxlength="300" required>
      <button class="btn">Add</button>
    </form>
    <div class="milestone"><b>Milestone:</b> <?= h($month['milestone']) ?></div>
    <p class="behind"><b>If you’re behind:</b> <?= h($phase['if_behind']) ?></p>
    <div class="pager">
      <?php if ($m > 1): ?><a class="btn" href="?p=plan&amp;m=<?= $m - 1 ?>">← Month <?= $m - 1 ?></a><?php endif; ?>
      <?php if ($m < 36): ?><a class="btn primary" href="?p=plan&amp;m=<?= $m + 1 ?>">Month <?= $m + 1 ?> →</a><?php endif; ?>
    </div>
  </section>

  <div class="stack">
    <section class="card">
      <h3>Plan vs actual</h3>
      <table class="kv">
        <tr><th></th><th class="r">Plan</th><th class="r">Actual</th></tr>
        <tr><td>Income</td><td class="r num"><?= money($target) ?></td><td class="r num"><?= $act['started'] ? money($act['income']) : '—' ?></td></tr>
        <tr><td>Debt at month end</td><td class="r num"><?= money($model['debt']) ?></td><td class="r num"><?= money($act['debt']) ?></td></tr>
        <tr><td>Loan payments</td><td class="r num"><?= money($model['toDebt'] > 0 ? $model['toDebt'] : 0) ?></td><td class="r num"><?= $act['started'] ? money($act['paid']) : '—' ?></td></tr>
      </table>
      <p class="muted small">Plan uses the base scenario with your simulator settings. Actuals come from Money and Loans.</p>
      <?php if ($act['started'] && $act['income'] > 0):
          $r = $act['income'] / $target;
          [$cls, $txt] = $r >= .95 ? ['ok', '● On track'] : ($r >= .7 ? ['warn', '▲ A little behind, which is normal'] : ['bad', '■ Behind. Read the note on the left']); ?>
        <p class="status <?= $cls ?>"><?= $txt ?></p>
      <?php endif; ?>
    </section>
    <section class="card">
      <h3>Month review</h3>
      <?= form_open('review_save', 'stack') ?>
        <input type="hidden" name="m" value="<?= $m ?>">
        <fieldset class="mood"><legend>How did this month feel?</legend>
          <?php foreach ([1 => 'Very hard', 2 => 'Hard', 3 => 'Okay', 4 => 'Good', 5 => 'Calm'] as $v => $lab): ?>
            <label><input type="radio" name="mood" value="<?= $v ?>"<?= (int)$review['mood'] === $v ? ' checked' : '' ?>><span><?= $lab ?></span></label>
          <?php endforeach; ?>
        </fieldset>
        <div class="field"><label for="note">Notes</label><textarea id="note" name="note" rows="4" placeholder="What went well, what drained you, what to change"><?= h($review['note']) ?></textarea></div>
        <button class="btn">Save review</button>
      </form>
    </section>
  </div>
</div>
