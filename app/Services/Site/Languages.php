<?php

namespace App\Services\Site;

use App\Support\Site\Owner;
use App\Support\Site\SiteDb as DB;
use DateTimeImmutable;

/**
 * Learn (table languages, kept from when it was languages only): anything you're learning, each with its own timeline
 * of 1–36 months, a learning curve of stages (months, goal, target in its own unit, checkpoint), monthly tasks
 * and a study log. Start from a language course template, or from a blank curve you shape yourself.
 */
class Languages
{
    /** The longest timeline. */
    public const MONTHS = 36;

    /** Starting points: key => label. "own" = a blank curve; the others are templates in languages.json (36 months). */
    public const STARTS = ['own' => 'My own plan (I set the stages)', 'generic' => 'Language course (A1 → B2)', 'chinese' => 'Chinese (HSK 1 → 5)'];

    public static function templates(): array
    {
        return json_decode((string) file_get_contents(resource_path('data/site/languages.json')), true, 512, JSON_THROW_ON_ERROR);
    }

    /** A plain curve to start your own plan from: three stages over the months (one when it's very short). */
    public static function blankCurve(int $months): array
    {
        if ($months < 3) {
            return [['from' => 1, 'to' => $months, 'name' => 'Learn', 'goal' => '', 'words' => 0, 'exam' => '']];
        }
        $a = (int) round($months / 3);
        $b = (int) round($months * 2 / 3);

        return [
            ['from' => 1, 'to' => $a, 'name' => 'Basics', 'goal' => 'Learn the foundations.', 'words' => 0, 'exam' => ''],
            ['from' => $a + 1, 'to' => $b, 'name' => 'Practice', 'goal' => 'Use it regularly on real examples.', 'words' => 0, 'exam' => ''],
            ['from' => $b + 1, 'to' => $months, 'name' => 'Confident', 'goal' => 'Use it on your own, at work or in a project.', 'words' => 0, 'exam' => ''],
        ];
    }

    /**
     * Something to learn, from a starting point ("own", "generic" or "chinese") with its stages and tasks. Returns its id.
     * Your own plan takes $months and $unit; the language courses run 36 months and count words.
     */
    public static function create(string $template, string $name, string $start, int $dailyMin, int $months = self::MONTHS, string $unit = 'lessons'): int
    {
        if ($template === 'own') {
            $months = max(1, min(self::MONTHS, $months));
            $t = ['name' => $name, 'native' => '', 'level_system' => '', 'stages' => self::blankCurve($months),
                'each_month' => ["Study {$dailyMin} minutes a day."], 'unit' => $unit !== '' ? $unit : 'lessons'];
        } else {
            $t = self::templates()[$template] ?? self::templates()['generic'];
            $months = self::MONTHS;
            $t['unit'] = 'words';
        }
        $name = $name !== '' ? $name : $t['name'];

        return DB::transaction(function () use ($t, $name, $start, $dailyMin, $months) {
            $uid = Owner::id();
            $id = Owner::insertGetId('languages', ['name' => $name, 'native' => $t['native'], 'level_system' => $t['level_system'],
                'start' => $start, 'months' => $months, 'unit' => $t['unit'], 'daily_min' => $dailyMin]);
            foreach ($t['stages'] as $s) {
                DB::table('lang_stages')->insert(['user_id' => $uid, 'lang_id' => $id, 'from_m' => $s['from'], 'to_m' => $s['to'], 'name' => $s['name'], 'goal' => $s['goal'], 'words' => $s['words'], 'exam' => $s['exam']]);
            }
            $rows = [];
            for ($m = 1; $m <= $months; $m++) {
                $tasks = $t['months'][(string) $m] ?? $t['each_month'] ?? [];
                foreach ($tasks as $i => $text) {
                    $rows[] = ['user_id' => $uid, 'lang_id' => $id, 'm' => $m, 'sort' => $i, 'text' => $text];
                }
            }
            if ($rows) {
                DB::table('lang_tasks')->insert($rows);
            }

            return $id;
        });
    }

    public static function all(): array
    {
        return DB::select('SELECT * FROM languages WHERE user_id = ? ORDER BY id', [uid()]);
    }

    public static function start(array $l): DateTimeImmutable
    {
        return new DateTimeImmutable($l['start'].'-01');
    }

    public static function monthLabel(array $l, int $m): string
    {
        return self::start($l)->modify('+'.($m - 1).' months')->format('M Y');
    }

    /** Month number in this language's timeline for a date (can be < 1 before it starts or > 36 after). */
    public static function monthOf(array $l, string $d): int
    {
        $s = self::start($l);
        $x = new DateTimeImmutable($d);

        return ((int) $x->format('Y') - (int) $s->format('Y')) * 12 + ((int) $x->format('n') - (int) $s->format('n')) + 1;
    }

    /** How many months this item's timeline runs (1–36). */
    public static function months(array $l): int
    {
        return max(1, min(self::MONTHS, (int) ($l['months'] ?? self::MONTHS)));
    }

    public static function currentMonth(array $l): int
    {
        return max(1, min(self::months($l), self::monthOf($l, today_ymd())));
    }

    /**
     * After the timeline got shorter: tasks in months that no longer exist are removed, stages are cut at the
     * new last month, and stages that start after it are removed.
     */
    public static function fitToMonths(int $langId, int $months): void
    {
        DB::delete('DELETE FROM lang_tasks WHERE user_id = ? AND lang_id = ? AND m > ?', [uid(), $langId, $months]);
        DB::delete('DELETE FROM lang_stages WHERE user_id = ? AND lang_id = ? AND from_m > ?', [uid(), $langId, $months]);
        DB::update('UPDATE lang_stages SET to_m = ? WHERE user_id = ? AND lang_id = ? AND to_m > ?', [$months, uid(), $langId, $months]);
    }

    public static function stages(int $langId): array
    {
        return DB::select('SELECT * FROM lang_stages WHERE user_id = ? AND lang_id = ? ORDER BY from_m', [uid(), $langId]);
    }

    public static function stageOf(array $stages, int $m): ?array
    {
        foreach ($stages as $s) {
            if ($m >= $s['from_m'] && $m <= $s['to_m']) {
                return $s;
            }
        }

        return $stages ? end($stages) : null;
    }

    /** Word target at the end of month $m: rises evenly through each stage toward its word goal. */
    public static function wordTarget(array $stages, int $m): int
    {
        $prev = 0;
        foreach ($stages as $s) {
            if ($m <= $s['to_m']) {
                $len = $s['to_m'] - $s['from_m'] + 1;
                $into = max(0, $m - $s['from_m'] + 1);

                return (int) round($prev + ($s['words'] - $prev) * $into / $len);
            }
            $prev = (int) $s['words'];
        }

        return $prev;
    }

    /** Study totals for a language: minutes this week / this month / all time, words logged, day streak. */
    public static function progress(array $l): array
    {
        $id = (int) $l['id'];
        $sum = fn (string $col, string $from) => (int) (DB::scalar("SELECT SUM($col) FROM study_log WHERE user_id = ? AND lang_id = ? AND d >= ? AND d <= ?", [uid(), $id, $from, today_ymd()]) ?? 0);
        $week = $sum('minutes', monday_this_week());
        $month = $sum('minutes', date('Y-m-01'));
        $total = $sum('minutes', '0001-01-01');
        $words = $sum('words', '0001-01-01');
        // Streak: consecutive days with study, ending today (or yesterday, so today isn't "lost" before you study).
        $days = array_flip(array_column(DB::select('SELECT DISTINCT d FROM study_log WHERE user_id = ? AND lang_id = ? AND d <= ?', [uid(), $id, today_ymd()]), 'd'));
        $streak = 0;
        $day = new DateTimeImmutable(today_ymd());
        if (! isset($days[$day->format('Y-m-d')])) {
            $day = $day->modify('-1 day');
        }
        while (isset($days[$day->format('Y-m-d')])) {
            $streak++;
            $day = $day->modify('-1 day');
        }
        $daysThisWeek = (int) date('N'); // Monday = 1
        $weekTarget = (int) $l['daily_min'] * $daysThisWeek;

        return compact('week', 'month', 'total', 'words', 'streak', 'weekTarget', 'daysThisWeek');
    }

    /** On-track verdict for the Overview: minutes this week against the daily target so far. */
    public static function status(array $l): array
    {
        if (self::monthOf($l, today_ymd()) < 1) {
            return ['none', 'Starts '.self::monthLabel($l, 1)];
        }
        $p = self::progress($l);
        $ratio = $p['weekTarget'] > 0 ? $p['week'] / $p['weekTarget'] : 1;
        $st = $ratio >= 0.8 ? 'ok' : ($ratio >= 0.4 ? 'warn' : 'bad');

        return [$st, "{$p['week']} of {$p['weekTarget']} min this week".($p['streak'] ? " · {$p['streak']}-day streak" : '')];
    }
}
