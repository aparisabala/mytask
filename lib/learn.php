<?php
declare(strict_types=1);

/* Languages: each one has its own 36-month timeline (stages, monthly tasks) and a study log. */

const LANG_MONTHS = 36;
const STUDY_SKILLS = ['Vocabulary', 'Listening', 'Speaking', 'Reading', 'Writing', 'Grammar', 'Class or tutor', 'Mock test'];

function lang_templates(): array
{
    return json_decode((string)file_get_contents(__DIR__ . '/languages.json'), true, 512, JSON_THROW_ON_ERROR);
}

/** Create a language from a template ("chinese", or "generic" for any other) with its stages and tasks. Returns its id. */
function lang_create(string $template, string $name, string $start, int $dailyMin): int
{
    $t = lang_templates()[$template] ?? lang_templates()['generic'];
    $name = $name !== '' ? $name : $t['name'];
    db()->beginTransaction();
    try {
        q('INSERT INTO languages(name, native, level_system, start, daily_min) VALUES (?, ?, ?, ?, ?)', [$name, $t['native'], $t['level_system'], $start, $dailyMin]);
        $id = (int)db()->lastInsertId();
        foreach ($t['stages'] as $s) {
            q('INSERT INTO lang_stages(lang_id, from_m, to_m, name, goal, words, exam) VALUES (?, ?, ?, ?, ?, ?, ?)',
                [$id, $s['from'], $s['to'], $s['name'], $s['goal'], $s['words'], $s['exam']]);
        }
        for ($m = 1; $m <= LANG_MONTHS; $m++) {
            $tasks = $t['months'][(string)$m] ?? $t['each_month'] ?? [];
            foreach ($tasks as $i => $text) q('INSERT INTO lang_tasks(lang_id, m, sort, text) VALUES (?, ?, ?, ?)', [$id, $m, $i, $text]);
        }
        db()->commit();
    } catch (Throwable $e) {
        db()->rollBack();
        throw $e;
    }
    return $id;
}

function languages(): array { return all('SELECT * FROM languages ORDER BY id'); }
function lang_start(array $l): DateTimeImmutable { return new DateTimeImmutable($l['start'] . '-01'); }
function lang_month_label(array $l, int $m): string { return lang_start($l)->modify('+' . ($m - 1) . ' months')->format('M Y'); }

/** Month number in this language's timeline for a date (can be < 1 before it starts or > 36 after). */
function lang_month_of(array $l, string $d): int
{
    $s = lang_start($l); $x = new DateTimeImmutable($d);
    return ((int)$x->format('Y') - (int)$s->format('Y')) * 12 + ((int)$x->format('n') - (int)$s->format('n')) + 1;
}
function lang_current_month(array $l): int { return max(1, min(LANG_MONTHS, lang_month_of($l, today()))); }

function lang_stages(int $langId): array { return all('SELECT * FROM lang_stages WHERE lang_id = ? ORDER BY from_m', [$langId]); }
function lang_stage_of(array $stages, int $m): ?array
{
    foreach ($stages as $s) if ($m >= $s['from_m'] && $m <= $s['to_m']) return $s;
    return $stages ? end($stages) : null;
}

/** Word target at the end of month $m: rises evenly through each stage toward its word goal. */
function lang_word_target(array $stages, int $m): int
{
    $prev = 0;
    foreach ($stages as $s) {
        if ($m <= $s['to_m']) {
            $len = $s['to_m'] - $s['from_m'] + 1;
            $into = max(0, $m - $s['from_m'] + 1);
            return (int)round($prev + ($s['words'] - $prev) * $into / $len);
        }
        $prev = (int)$s['words'];
    }
    return $prev;
}

/** Study totals for a language: minutes this week / this month / all time, words logged, day streak. */
function lang_progress(array $l): array
{
    $id = (int)$l['id'];
    $monday = date('Y-m-d', strtotime('monday this week'));
    $sum = fn(string $col, string $from) => (int)(val("SELECT SUM($col) FROM study_log WHERE lang_id = ? AND d >= ? AND d <= ?", [$id, $from, today()]) ?? 0);
    $week = $sum('minutes', $monday);
    $month = $sum('minutes', date('Y-m-01'));
    $total = $sum('minutes', '0001-01-01');
    $words = $sum('words', '0001-01-01');
    // Streak: consecutive days with study, ending today (or yesterday, so today isn't "lost" before you study).
    $days = array_flip(array_column(all('SELECT DISTINCT d FROM study_log WHERE lang_id = ? AND d <= ?', [$id, today()]), 'd'));
    $streak = 0;
    $day = new DateTimeImmutable(today());
    if (!isset($days[$day->format('Y-m-d')])) $day = $day->modify('-1 day');
    while (isset($days[$day->format('Y-m-d')])) { $streak++; $day = $day->modify('-1 day'); }
    $daysThisWeek = (int)date('N'); // Monday = 1
    $weekTarget = (int)$l['daily_min'] * $daysThisWeek;
    return compact('week', 'month', 'total', 'words', 'streak', 'weekTarget', 'daysThisWeek');
}

/** On-track verdict for the Overview: minutes this week against the daily target so far. */
function lang_status(array $l): array
{
    if (lang_month_of($l, today()) < 1) return ['none', 'Starts ' . lang_month_label($l, 1)];
    $p = lang_progress($l);
    $ratio = $p['weekTarget'] > 0 ? $p['week'] / $p['weekTarget'] : 1;
    $st = $ratio >= 0.8 ? 'ok' : ($ratio >= 0.4 ? 'warn' : 'bad');
    return [$st, "{$p['week']} of {$p['weekTarget']} min this week" . ($p['streak'] ? " · {$p['streak']}-day streak" : '')];
}
