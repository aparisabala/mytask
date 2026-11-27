<?php

namespace App\Services\Site;

use App\Support\Site\Owner;
use App\Support\Site\SiteDb as DB;

/**
 * A new user's own copy of the plan: their settings (starting this month), the plan's tasks, and a first language.
 * The tables and the shared plan template (phases, months) come from the migration.
 */
class Install
{
    /** The original plan (phases, months, tasks, targets, settings), from resources/data/site/seed.json. */
    public static function seedData(): array
    {
        return json_decode((string) file_get_contents(resource_path('data/site/seed.json')), true, 512, JSON_THROW_ON_ERROR);
    }

    /** Sets up user $id once (nothing happens when they already have settings). */
    public static function seedUser(int $id): void
    {
        Owner::as($id, function () {
            if (Owner::table('settings')->exists()) {
                return;
            }
            $s = self::seedData();
            $d = $s['defaults'];
            $r = $s['rules'];
            // The plan's amounts are written in dollars; your own amounts are kept in taka.
            $rate = (float) config('site.usd_rate_default');
            $start = date('Y-m');
            DB::transaction(function () use ($s, $d, $r, $rate, $start) {
                foreach ([
                    'start' => $start, 'rate2' => $d['rate2'],
                    'neg_month' => $d['negM'], 'negotiate' => $d['neg'] ? '1' : '0',
                    'family' => round($d['family'] * $rate), 'personal' => round($d['personal'] * $rate),
                    'scenario' => 'base', 'buffer_share' => $r['bufferShare'], 'allowance_share' => $r['allowanceShare'],
                    'allowance_threshold' => round($r['allowanceThreshold'] * $rate),
                    'usd_rate' => $rate, 'currency' => 'BDT',
                ] as $k => $v) {
                    Owner::insert('settings', ['k' => $k, 'v' => (string) $v]);
                }
                self::seedTasks($s);
                Languages::create('chinese', '', $start, 30);
            });
        });
    }

    /** The plan's tasks for every month, for the current user. */
    public static function seedTasks(array $s): void
    {
        $rows = [];
        foreach ($s['months'] as $m) {
            foreach ($m['tasks'] as $i => $text) {
                $rows[] = ['user_id' => Owner::id(), 'm' => $m['m'], 'sort' => $i, 'text' => $text];
            }
        }
        DB::table('tasks')->insert($rows);
    }
}
