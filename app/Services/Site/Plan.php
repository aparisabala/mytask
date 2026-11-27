<?php

namespace App\Services\Site;

use App\Support\Site\SiteDb as DB;

/** The 36-month plan: phases and months (the template everyone shares), and your tasks and reviews. */
class Plan
{
    public static function phases(): array
    {
        return DB::select('SELECT * FROM phases ORDER BY id');
    }

    public static function phaseOf(int $m): array
    {
        return DB::selectOne('SELECT * FROM phases WHERE ? BETWEEN from_m AND to_m', [$m]);
    }

    public static function month(int $m): array
    {
        return DB::selectOne('SELECT * FROM months WHERE m = ?', [$m]);
    }

    public static function tasks(int $m): array
    {
        return DB::select('SELECT * FROM tasks WHERE user_id = ? AND m = ? ORDER BY sort, id', [uid(), $m]);
    }

    /** [m => [tasks, done]] */
    public static function taskCounts(): array
    {
        $out = [];
        foreach (DB::select('SELECT m, COUNT(*) n, SUM(done) d FROM tasks WHERE user_id = ? GROUP BY m', [uid()]) as $r) {
            $out[(int) $r['m']] = [(int) $r['n'], (int) $r['d']];
        }

        return $out;
    }

    public static function review(int $m): ?array
    {
        return DB::selectOne('SELECT * FROM reviews WHERE user_id = ? AND m = ?', [uid(), $m]);
    }
}
