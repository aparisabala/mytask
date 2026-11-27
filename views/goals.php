<?php
/* Goals: the 36-month plan (tasks per month), job and client applications, and languages. */
$cm = current_month();
[$tn, $td] = task_counts()[$cm] ?? [0, 0];
$week = (int)val('SELECT COUNT(*) FROM jobs WHERE d >= ?', [date('Y-m-d', strtotime('monday this week'))]);
$langs = languages();
$lg = $langs[0] ?? null;
$lp = $lg ? lang_progress($lg) : null;
$nextExam = null;
if ($lg) {
    $raw = max(1, lang_month_of($lg, today()));
    foreach (lang_stages((int)$lg['id']) as $s) if ($s['exam'] !== '' && (int)$s['to_m'] >= $raw) { $nextExam = [$s['exam'], lang_month_label($lg, (int)$s['to_m'])]; break; }
}
?>
<section class="page-head">
  <p class="eyebrow">Goals</p>
  <h1>Goals</h1>
  <p class="muted">Your 36-month plan month by month, the jobs and clients you apply to, and the language you’re learning.</p>
</section>

<div class="tiles">
  <?= tile('Tasks this month', "$td / $tn", h(month_label($cm)), $tn && $td === $tn ? 'good' : '') ?>
  <?= tile('Applications', (string)$week, 'this week · goal 25', $week >= 25 ? 'good' : '') ?>
  <?php if ($lg): ?>
    <?= tile(h($lg['name']), $lp['week'] . ' min', 'this week · goal ' . $lp['weekTarget'], $lp['weekTarget'] && $lp['week'] >= $lp['weekTarget'] * .8 ? 'good' : '') ?>
    <?= tile('Next exam', $nextExam ? h($nextExam[0]) : '—', $nextExam ? h($nextExam[1]) : '') ?>
  <?php endif; ?>
</div>

<div class="actions">
  <?= modal_button('m-job', '+ Application') ?>
  <?php if ($lg): ?><?= modal_button('m-study', '+ Log study', 'btn') ?><?php endif; ?>
</div>

<?= section_tabs(['plan' => 'Plan', 'jobs' => 'Jobs', 'learn' => 'Learn']) ?>

<section class="part" id="plan"><h2 class="part-title">Plan</h2><?= partial('plan') ?></section>
<section class="part" id="jobs"><h2 class="part-title">Jobs and clients</h2><?= partial('jobs') ?></section>
<section class="part" id="learn"><h2 class="part-title">Learn</h2><?= partial('learn') ?></section>
