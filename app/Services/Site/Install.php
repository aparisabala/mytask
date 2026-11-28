<?php

namespace App\Services\Site;

use App\Support\Site\Owner;

/**
 * A new account starts fresh: no tasks, no learning, no money of anyone else's, only the rule settings the
 * calculations need (plan start this month, exchange rate, buffer and allowance shares). Everything else is
 * the user's own. (Someone's saved plan comes back with a seeder; see `php artisan site:make-seeder`.)
 *
 * The shared plan template (phases and months, from resources/data/site/seed.json) is added by the migration.
 */
class Install
{
    /** The plan template and its rules, from resources/data/site/seed.json. */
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
            $d = self::seedData()['defaults'];
            $r = self::seedData()['rules'];
            $rate = (float) config('site.usd_rate_default');
            foreach ([
                'start' => date('Y-m'), 'currency' => 'BDT', 'usd_rate' => $rate, 'scenario' => 'base',
                // your own costs and interest plans start empty: you enter them (Debts → Debt-free? → Change assumptions)
                'family' => 0, 'personal' => 0, 'negotiate' => '0', 'rate2' => $d['rate2'], 'neg_month' => $d['negM'],
                // how the model splits a surplus (Settings → Plan)
                'buffer_share' => $r['bufferShare'], 'allowance_share' => $r['allowanceShare'],
                'allowance_threshold' => round($r['allowanceThreshold'] * $rate),
            ] as $k => $v) {
                Owner::insert('settings', ['k' => $k, 'v' => (string) $v]);
            }
        });
    }
}
