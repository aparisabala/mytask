<?php
/* Learn: languages, each with a 36-month timeline (stages + exams), monthly tasks and a study log. */
$langs = languages();
$lid = (int)($_GET['l'] ?? ($langs[0]['id'] ?? 0));
$lang = null;
foreach ($langs as $x) if ((int)$x['id'] === $lid) $lang = $x;
$lang ??= $langs[0] ?? null;
$addForm = function (bool $first) {
    $o = form_open('lang_add', 'stack')
        . "<div class='row'><div class='field'><label for='nt'>Course</label><select id='nt' name='template'><option value='generic'>Any language (A1 → B2 levels)</option><option value='chinese'>Chinese (HSK)</option></select></div>"
        . "<div class='field'><label for='nn'>Language</label><input id='nn' name='name' maxlength='60' placeholder='e.g. Arabic, Japanese, German'></div></div>"
        . "<div class='row'><div class='field'><label for='ns'>Start month</label><input type='month' id='ns' name='start' value='" . h(date('Y-m')) . "' required></div>"
        . "<div class='field'><label for='nd'>Minutes a day</label><input type='number' id='nd' name='daily_min' min='5' max='600' value='20' required></div></div>"
        . "<button class='btn" . ($first ? ' primary' : '') . "'>Add language</button></form>";
    return $o;
};
?>
<?php if (!$lang): ?>
<section class="card"><p class="empty">No language yet. Each language gets a 36-month timeline with stages, monthly tasks and a study log.</p><div><?= modal_button('m-lang-add', '+ Language') ?></div></section>
<?= modal('m-lang-add', 'Add a language', $addForm(true)) ?>
<?php return; endif;

$id = (int)$lang['id'];
$stages = lang_stages($id);
$cur = lang_current_month($lang);
$raw = lang_month_of($lang, today());
$m = max(1, min(LANG_MONTHS, (int)($_GET['lm'] ?? $cur)));
$stage = lang_stage_of($stages, $m);
$curStage = lang_stage_of($stages, $cur);
$p = lang_progress($lang);
$tasks = all('SELECT * FROM lang_tasks WHERE lang_id = ? AND m = ? ORDER BY sort, id', [$id, $m]);
$doneN = count(array_filter($tasks, fn($t) => $t['done']));
$taskCounts = [];
foreach (all('SELECT m, COUNT(*) n, SUM(done) d FROM lang_tasks WHERE lang_id = ? GROUP BY m', [$id]) as $r) $taskCounts[(int)$r['m']] = [(int)$r['n'], (int)$r['d']];
$wordTarget = lang_word_target($stages, max(1, $raw));
$exams = [];
foreach ($stages as $s) if ($s['exam'] !== '') $exams[(int)$s['to_m']] = $s['exam'];
$nextExam = null;
foreach ($exams as $em => $ex) if ($em >= max(1, $raw)) { $nextExam = [$em, $ex]; break; }
$log = all('SELECT * FROM study_log WHERE lang_id = ? ORDER BY d DESC, id DESC LIMIT 12', [$id]);
$weekTone = $raw < 1 ? '' : ($p['week'] >= $p['weekTarget'] * 0.8 ? 'good' : ($p['week'] < $p['weekTarget'] * 0.4 ? 'bad' : ''));
$base = '?p=goals&amp;l=' . $id;
?>
<div class="card-head lang-head">
  <h3><?= h($lang['name']) ?><?php if ($lang['native'] !== ''): ?> <span class="native" lang="zh"><?= h($lang['native']) ?></span><?php endif; ?> <span class="muted small">· month <?= $cur ?> of <?= LANG_MONTHS ?></span></h3>
  <span class="btns"><?= modal_button('m-study', '+ Log study', 'btn small primary') ?><?= modal_button('m-lang', 'Settings', 'btn small') ?><?= modal_button('m-lang-add', '+ Language', 'btn small') ?></span>
</div>
<p class="muted"><?= $raw < 1 ? 'The timeline starts in ' . h(lang_month_label($lang, 1)) . '. You can log study from today; it all counts.' : 'Now: ' . h($curStage['name']) . '. ' . h($curStage['goal']) ?> This week: <strong><?= $p['week'] ?> of <?= $p['weekTarget'] ?> min</strong><?= $p['streak'] ? ' · ' . $p['streak'] . '-day streak' : '' ?> · <?= $p['words'] ?> words.</p>

<?php if (count($langs) > 1): ?>
<nav class="filters" aria-label="Languages">
  <?php foreach ($langs as $x): ?><a href="?p=goals&amp;l=<?= (int)$x['id'] ?>"<?= (int)$x['id'] === $id ? ' aria-current="page"' : '' ?>><?= h($x['name']) ?></a><?php endforeach; ?>
</nav>
<?php endif; ?>

<section class="card">
  <div class="card-head"><h2>Timeline</h2><span class="muted small"><?= (int)$lang['daily_min'] ?> min a day ≈ <?= round($lang['daily_min'] * 30.4 / 60) ?> hours a month</span></div>
  <div class="strip" role="img" aria-label="36-month timeline, month <?= $cur ?> now">
    <?php foreach ($stages as $s): ?>
      <div class="seg" style="grid-column:<?= (int)$s['from_m'] ?> / <?= (int)$s['to_m'] + 1 ?>" title="<?= h($s['name']) ?>: <?= h($s['goal']) ?>"><span><?= h($s['name']) ?></span></div>
    <?php endforeach; ?>
    <?php for ($i = 1; $i <= LANG_MONTHS; $i++):
        [$n, $d] = $taskCounts[$i] ?? [0, 0];
        $state = $i === $cur && $raw >= 1 ? 'now' : ($raw >= 1 && $i < $cur ? ($n && $d === $n ? 'ok' : ($d > 0 ? 'warn' : 'bad')) : 'future'); ?>
      <a class="cell <?= $state ?><?= $i === $m ? ' sel' : '' ?><?= isset($exams[$i]) ? ' exam' : '' ?>" style="grid-column:<?= $i ?>" href="<?= $base ?>&amp;lm=<?= $i ?>" title="Month <?= $i ?> · <?= h(lang_month_label($lang, $i)) ?><?= isset($exams[$i]) ? ' · ' . h($exams[$i]) : '' ?> · <?= $d ?>/<?= $n ?> tasks"></a>
    <?php endfor; ?>
  </div>
  <div class="legend"><span><i class="sw bar" style="--c:var(--good)"></i>All tasks done</span><span><i class="sw bar" style="--c:var(--warn)"></i>Some done</span><span><i class="sw bar" style="--c:var(--bad)"></i>None done</span><span><i class="sw bar" style="--c:var(--accent)"></i>Now</span><span><i class="examdot"></i>Exam</span></div>
  <div class="phases">
    <?php foreach ($stages as $s): ?>
      <a class="phase<?= $curStage && (int)$s['id'] === (int)$curStage['id'] && $raw >= 1 ? ' current' : '' ?>" href="<?= $base ?>&amp;lm=<?= (int)$s['from_m'] ?>">
        <span class="range num">Months <?= (int)$s['from_m'] ?>–<?= (int)$s['to_m'] ?> · <?= h(lang_month_label($lang, (int)$s['from_m'])) ?></span>
        <strong><?= h($s['name']) ?></strong>
        <span class="small"><?= h($s['goal']) ?></span>
        <span class="muted small"><?= (int)$s['words'] ?> words<?= $s['exam'] !== '' ? ' · ' . h($s['exam']) . ' in ' . h(lang_month_label($lang, (int)$s['to_m'])) : '' ?></span>
      </a>
    <?php endforeach; ?>
  </div>
</section>

<div class="grid2">
  <section class="card">
    <div class="card-head">
      <div><p class="tag"><?= h($stage['name']) ?></p><h2>Month <?= $m ?> · <?= h(lang_month_label($lang, $m)) ?></h2></div>
      <span class="pager"><?php if ($m > 1): ?><a class="btn small" href="<?= $base ?>&amp;lm=<?= $m - 1 ?>" aria-label="Previous month">←</a><?php endif; ?><?php if ($m < LANG_MONTHS): ?><a class="btn small" href="<?= $base ?>&amp;lm=<?= $m + 1 ?>" aria-label="Next month">→</a><?php endif; ?></span>
    </div>
    <?= progress($doneN, count($tasks)) ?>
    <ul class="tasks"><?php foreach ($tasks as $t) echo task_row($t, false, 'ltask_toggle'); ?></ul>
    <?php if (isset($exams[$m])): ?><div class="milestone"><b>Exam this month:</b> <?= h($exams[$m]) ?>. Book it at least 6 weeks ahead.</div><?php endif; ?>
    <?php if ($m !== $cur && $raw >= 1): ?><a href="<?= $base ?>">Back to this month →</a><?php endif; ?>
  </section>

  <section class="card">
    <div class="card-head"><h3>Study log</h3><?= modal_button('m-study', '+ Log study', 'btn small primary') ?></div>
    <?php if ($log): ?>
    <div class="tablewrap"><table>
      <thead><tr><th>Date</th><th>What</th><th class="r">Min</th><th class="r">Words</th><th>Note</th><th></th></tr></thead>
      <tbody><?php foreach ($log as $r): ?>
        <tr><td class="num"><?= h($r['d']) ?></td><td><?= h($r['skill']) ?></td><td class="r num"><?= (int)$r['minutes'] ?></td><td class="r num"><?= (int)$r['words'] ?: '' ?></td><td><?= h($r['note']) ?></td><td><?= delete_button('study_delete', (int)$r['id'], 'entry') ?></td></tr>
      <?php endforeach; ?></tbody>
    </table></div>
    <?php else: ?><p class="empty">Nothing logged yet. Even 10 minutes counts; log it.</p><?php endif; ?>
  </section>
</div>

<?= modal('m-study', 'Log study: ' . $lang['name'],
    form_open('study_add', 'stack') . '<input type="hidden" name="lang_id" value="' . $id . '">'
    . '<div class="row"><div class="field"><label for="sd">Date</label><input type="date" id="sd" name="d" value="' . today() . '" required></div>'
    . '<div class="field"><label for="smin">Minutes</label><input type="number" id="smin" name="minutes" min="1" max="1440" value="' . (int)$lang['daily_min'] . '" required></div>'
    . '<div class="field"><label for="sw">New words</label><input type="number" id="sw" name="words" min="0" max="10000" placeholder="0"></div></div>'
    . '<div class="row"><div class="field"><label for="ssk">What</label><select id="ssk" name="skill">' . options(STUDY_SKILLS, 'Vocabulary') . '</select></div>'
    . '<div class="field"><label for="sno">Note (optional)</label><input id="sno" name="note" maxlength="200" placeholder="e.g. lesson 3, tones"></div></div>'
    . '<button class="btn primary">Log it</button></form>') ?>
<?= modal('m-lang', 'Settings for ' . $lang['name'],
    form_open('lang_update', 'stack') . '<input type="hidden" name="id" value="' . $id . '">'
    . '<div class="field"><label for="ln">Name</label><input id="ln" name="name" maxlength="60" value="' . h($lang['name']) . '" required></div>'
    . '<div class="row"><div class="field"><label for="ls">Timeline starts</label><input type="month" id="ls" name="start" value="' . h($lang['start']) . '" required></div>'
    . '<div class="field"><label for="ld">Minutes a day</label><input type="number" id="ld" name="daily_min" min="5" max="600" value="' . (int)$lang['daily_min'] . '" required></div></div>'
    . '<button class="btn primary">Save</button></form>'
    . '<p class="muted small">Moving the start month shifts the whole timeline; ticked tasks and your study log stay.</p><hr>'
    . delete_button('lang_delete', $id, $lang['name'] . ' and its log')) ?>
<?= modal('m-lang-add', 'Add another language', $addForm(false)
    . '<p class="muted small">Tip: one language at a time until the first reaches its third stage. Two beginner languages at once usually slow both down.</p>') ?>
