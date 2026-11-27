<?php
$dbFile = realpath(db_path()) ?: db_path();
$size = is_file($dbFile) ? filesize($dbFile) : 0;
?>
<section class="page-head">
  <p class="eyebrow">Settings</p>
  <h1>Settings and backup</h1>
</section>

<div class="grid2">
  <section class="card">
    <h2>Plan</h2>
    <?= form_open('settings_save', 'stack') ?>
      <div class="field"><label for="st">Plan starts</label><input type="month" id="st" name="start" value="<?= h(setting('start')) ?>" required></div>
      <div class="row">
        <div class="field"><label for="bs">Buffer share of surplus (%)</label><input type="number" id="bs" name="buffer_share" min="0" max="100" step="1" value="<?= h(round((float)setting('buffer_share') * 100)) ?>" required></div>
        <div class="field"><label for="as">Peace allowance (%)</label><input type="number" id="as" name="allowance_share" min="0" max="100" step="1" value="<?= h(round((float)setting('allowance_share') * 100)) ?>" required></div>
      </div>
      <div class="field"><label for="at">Peace allowance starts above ($/month income)</label><input type="number" id="at" name="allowance_threshold" min="0" step="50" value="<?= h(setting('allowance_threshold')) ?>" required></div>
      <button class="btn primary">Save settings</button>
    </form>
  </section>

  <section class="card">
    <h2>Backup</h2>
    <p>Everything lives in one file: <span class="num small"><?= h($dbFile) ?></span> (<?= number_format($size / 1024, 0) ?> KB).</p>
    <p class="muted">Download a copy now and then and keep it in Google Drive or on a USB stick. To restore, stop the app and replace that file with the backup.</p>
    <div class="row wrap"><a class="btn primary" href="?p=backup">Download database backup</a></div>
    <h3>Spreadsheets</h3>
    <div class="row wrap">
      <a class="btn small" href="?p=export&amp;t=entries">Money CSV</a>
      <a class="btn small" href="?p=export&amp;t=loans">Loan payments CSV</a>
      <a class="btn small" href="?p=export&amp;t=jobs">Applications CSV</a>
      <a class="btn small" href="?p=export&amp;t=tasks">Tasks CSV</a>
    </div>
    <h3>Reset</h3>
    <details class="del"><summary>Restore the original task list…</summary>
      <p class="muted small">Replaces every month’s tasks with the original plan and clears all ticks. Money, loans, jobs and reviews are kept.</p>
      <?= form_open('tasks_reset') ?><button class="btn danger">Restore original tasks</button></form>
    </details>
  </section>
</div>
