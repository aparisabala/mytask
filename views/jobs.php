<?php
$status = (string)($_GET['s'] ?? '');
$jobs = isset(JOB_STATUSES[$status])
    ? all('SELECT * FROM jobs WHERE status = ? ORDER BY d DESC, id DESC', [$status])
    : all('SELECT * FROM jobs ORDER BY d DESC, id DESC LIMIT 200');
$funnel = array_column(all('SELECT status, COUNT(*) n FROM jobs GROUP BY status'), 'n', 'status');
$total = array_sum($funnel);
[$from, $to] = data_range(current_month());
$thisMonth = (int)val('SELECT COUNT(*) FROM jobs WHERE d BETWEEN ? AND ?', [$from, $to]);
$week = (int)val('SELECT COUNT(*) FROM jobs WHERE d >= ?', [date('Y-m-d', strtotime('monday this week'))]);
$reached = ($funnel['interview'] ?? 0) + ($funnel['offer'] ?? 0) + ($funnel['hired'] ?? 0);
?>
<section class="page-head">
  <p class="eyebrow">Data input</p>
  <h1>Job and client applications</h1>
  <p class="muted">Aim for 5 tailored applications every weekday (about 25 a week) until you have a steady contract. Track replies here so you can see what works.</p>
</section>

<div class="tiles">
  <?= tile('This week', (string)$week, 'goal 25', $week >= 25 ? 'good' : '') ?>
  <?= tile('This month', (string)$thisMonth, 'goal ~100') ?>
  <?= tile('All time', (string)$total) ?>
  <?= tile('Reached interview', $total ? round($reached / $total * 100) . '%' : '—', $reached . ' total') ?>
</div>

<div class="grid2 wide-left">
  <section class="card">
    <div class="card-head">
      <h2>Applications</h2>
      <a class="btn small" href="?p=export&amp;t=jobs">CSV</a>
    </div>
    <div class="filters">
      <a href="?p=jobs"<?= $status === '' ? ' aria-current="page"' : '' ?>>All <span class="num"><?= $total ?></span></a>
      <?php foreach (JOB_STATUSES as $k => $lab): ?>
        <a href="?p=jobs&amp;s=<?= $k ?>"<?= $status === $k ? ' aria-current="page"' : '' ?>><?= h($lab) ?> <span class="num"><?= (int)($funnel[$k] ?? 0) ?></span></a>
      <?php endforeach; ?>
    </div>
    <?php if (!$jobs): ?><p class="empty">No applications here yet. Add the first one with the form.</p><?php else: ?>
    <div class="tablewrap"><table>
      <thead><tr><th>Date</th><th>Company</th><th>Role</th><th>Channel</th><th class="r">$/mo</th><th>Status</th><th>Next step</th><th></th></tr></thead>
      <tbody><?php foreach ($jobs as $j): ?>
        <tr><td class="num"><?= h($j['d']) ?></td><td><?= h($j['company']) ?></td><td><?= h($j['role']) ?></td><td><?= h($j['channel']) ?></td>
          <td class="r num"><?= $j['rate'] !== null ? money((float)$j['rate']) : '' ?></td>
          <td><?= form_open('job_status', 'inline') ?><input type="hidden" name="id" value="<?= (int)$j['id'] ?>">
            <label class="sr-only" for="js<?= (int)$j['id'] ?>">Status</label>
            <select id="js<?= (int)$j['id'] ?>" name="status" data-autosubmit><?= options(JOB_STATUSES, $j['status'], true) ?></select>
            <noscript><button class="btn small">Set</button></noscript></form></td>
          <td><?= h($j['next_step']) ?></td>
          <td><?= delete_button('job_delete', (int)$j['id'], 'application') ?></td></tr>
      <?php endforeach; ?></tbody></table></div>
    <?php endif; ?>
  </section>

  <section class="card">
    <h2>Add application</h2>
    <?= form_open('job_add', 'stack') ?>
      <div class="row">
        <div class="field"><label for="jd">Date</label><input type="date" id="jd" name="d" value="<?= today() ?>" required></div>
        <div class="field"><label for="jst">Status</label><select id="jst" name="status"><?= options(JOB_STATUSES, 'applied', true) ?></select></div>
      </div>
      <div class="field"><label for="jc">Company or client</label><input id="jc" name="company" required maxlength="120"></div>
      <div class="field"><label for="jr">Role</label><input id="jr" name="role" maxlength="120" placeholder="Full-stack developer (contract)"></div>
      <div class="row">
        <div class="field"><label for="jch">Channel</label><select id="jch" name="channel"><?= options(JOB_CHANNELS, 'LinkedIn') ?></select></div>
        <div class="field"><label for="jrate">Pay ($/month)</label><input type="number" id="jrate" name="rate" min="0" step="1"></div>
      </div>
      <div class="field"><label for="jn">Next step</label><input id="jn" name="next_step" maxlength="200" placeholder="Follow up on Thursday"></div>
      <button class="btn primary">Add application</button>
    </form>
  </section>
</div>
