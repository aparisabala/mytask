<?php
$dbc = db_config();
$size = db_size();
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
      <div class="field"><label for="at">Peace allowance starts above (৳/month income)</label><input type="number" id="at" name="allowance_threshold" min="0" step="500" value="<?= h(setting('allowance_threshold')) ?>" required></div>
      <div class="field"><label for="ur">Exchange rate (৳ per 1 US dollar)</label><input type="number" id="ur" name="usd_rate" min="1" max="1000" step="0.01" value="<?= h(usd_rate()) ?>" required></div>
      <p class="muted small">The built-in plan was written in dollars. Its monthly income targets and the amounts in tasks and milestones are shown in taka at this rate, so changing it updates them everywhere. Your own entries are always in taka.</p>
      <button class="btn primary">Save settings</button>
    </form>
  </section>

  <section class="card" id="email">
    <h2>Email reminders</h2>
    <p class="muted small">Used for payment reminders (Payment dates page). For Gmail: host <span class="num">smtp.gmail.com</span>, port 587, STARTTLS, your Gmail address as user, and an <b>app password</b> (Google Account → Security → 2-Step Verification → App passwords), not your normal password.</p>
    <?php $sc = smtp_config(); $err = (string)setting('reminders_error', ''); ?>
    <?php if ($err !== ''): ?><p class="flash err">Last send failed: <?= h($err) ?></p><?php endif; ?>
    <?= form_open('smtp_save', 'stack') ?>
      <div class="row">
        <div class="field"><label for="mh">Mail server (SMTP host)</label><input id="mh" name="smtp_host" maxlength="190" value="<?= h($sc['host']) ?>" placeholder="smtp.gmail.com"></div>
        <div class="field"><label for="mp">Port</label><input type="number" id="mp" name="smtp_port" min="1" max="65535" value="<?= (int)$sc['port'] ?>" required></div>
        <div class="field"><label for="ms">Security</label><select id="ms" name="smtp_secure"><?= options(['tls' => 'STARTTLS (587)', 'ssl' => 'SSL (465)', 'none' => 'None (local only)'], $sc['secure'], true) ?></select></div>
      </div>
      <div class="row">
        <div class="field"><label for="mu">User</label><input id="mu" name="smtp_user" maxlength="190" value="<?= h($sc['user']) ?>" autocomplete="off" placeholder="you@gmail.com"></div>
        <div class="field"><label for="mw">Password<?= $sc['pass'] !== '' ? ' (saved; leave blank to keep)' : '' ?></label><input type="password" id="mw" name="smtp_pass" maxlength="200" autocomplete="new-password"></div>
      </div>
      <div class="row">
        <div class="field"><label for="mf">Send from</label><input type="email" id="mf" name="smtp_from" maxlength="190" value="<?= h($sc['from']) ?>" placeholder="you@gmail.com"></div>
        <div class="field"><label for="mt">Send reminders to</label><input type="email" id="mt" name="remind_to" maxlength="190" value="<?= h($sc['to'] !== '' ? $sc['to'] : $USER['email']) ?>"></div>
      </div>
      <button class="btn primary">Save email settings</button>
    </form>
    <?php if (smtp_ready()): ?>
    <div class="row wrap">
      <?= form_open('smtp_test', 'inline') ?><button class="btn">Send test email</button></form>
      <?= form_open('reminders_run', 'inline') ?><button class="btn">Send due reminders now</button></form>
    </div>
    <?php endif; ?>
    <p class="muted small">The app checks for due reminders once a day when someone opens it. To get them even when nobody opens the app, schedule <span class="num">tools\send-reminders.bat</span> daily in Windows Task Scheduler. The mail password is kept in the database and left out of backups.</p>
  </section>

  <section class="card">
    <h2>Your account</h2>
    <p class="muted small">Signed in as <?= h($USER['name']) ?> · <?= h($USER['email']) ?></p>
    <?= form_open('password_change', 'stack') ?>
      <div class="field"><label for="pc">Current password</label><input type="password" id="pc" name="current" required autocomplete="current-password"></div>
      <div class="row">
        <div class="field"><label for="pn">New password</label><input type="password" id="pn" name="new" required minlength="<?= PASSWORD_MIN ?>" autocomplete="new-password"></div>
        <div class="field"><label for="pn2">New password again</label><input type="password" id="pn2" name="new2" required minlength="<?= PASSWORD_MIN ?>" autocomplete="new-password"></div>
      </div>
      <button class="btn">Change password</button>
    </form>
    <h3>People with access</h3>
    <ul class="people">
      <?php foreach (all('SELECT id, name, email FROM users ORDER BY id') as $u): ?>
        <li><span><?= h($u['name']) ?> <span class="muted small"><?= h($u['email']) ?></span></span><?= (int)$u['id'] === (int)$USER['id'] ? '<span class="muted small">you</span>' : delete_button('user_delete', (int)$u['id'], 'account') ?></li>
      <?php endforeach; ?>
    </ul>
    <details class="edit"><summary>Add a person</summary>
      <?= form_open('user_add', 'stack') ?>
        <div class="row">
          <div class="field"><label for="un">Name</label><input id="un" name="name" required maxlength="80"></div>
          <div class="field"><label for="ue">Email</label><input type="email" id="ue" name="email" required maxlength="190"></div>
        </div>
        <div class="field"><label for="up">Password (at least <?= PASSWORD_MIN ?> characters)</label><input type="password" id="up" name="password" required minlength="<?= PASSWORD_MIN ?>" autocomplete="new-password"></div>
        <button class="btn">Add account</button>
      </form>
      <p class="muted small">Everyone with an account sees and edits the same plan.</p>
    </details>
  </section>

  <section class="card">
    <h2>Backup</h2>
    <p>Everything lives in the MySQL database <span class="num small"><?= h($dbc['name']) ?></span> on <span class="num small"><?= h($dbc['host']) ?></span> (<?= number_format($size / 1024, 0) ?> KB).</p>
    <p class="muted">Download a copy now and then and keep it in Google Drive or on a USB stick. To restore, import the .sql file in phpMyAdmin (Import tab) into the same database.</p>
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
