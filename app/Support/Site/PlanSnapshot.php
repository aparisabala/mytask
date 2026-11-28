<?php

namespace App\Support\Site;

use App\Models\User;
use App\Services\Site\Settings;

/**
 * One site user's account and plan data as plain arrays (export), and back into the database (restore).
 * Used by `php artisan site:make-seeder` and the seeders it writes (e.g. database/seeders/ParisBalaSeeder.php).
 *
 * Rows keep their old ids only to link them up again: restore gives every row a new id and points the
 * links (account, loan, language, payment) at the new ones, so it works on a database that already has data.
 */
class PlanSnapshot
{
    /** table => [column => table its id points to]. Parents first. */
    public const TABLES = [
        'settings' => [],
        'tasks' => [],
        'reviews' => [],
        'accounts' => [],
        'account_balances' => ['account_id' => 'accounts'],
        'entries' => ['account_id' => 'accounts'],
        'loans' => ['account_id' => 'accounts'],
        'loan_moves' => ['loan_id' => 'loans', 'account_id' => 'accounts'],
        'transfers' => ['from_id' => 'accounts', 'to_id' => 'accounts'],
        'lendings' => ['account_id' => 'accounts'],
        'job_applications' => [],
        'languages' => [],
        'lang_stages' => ['lang_id' => 'languages'],
        'lang_tasks' => ['lang_id' => 'languages'],
        'study_log' => ['lang_id' => 'languages'],
        'income_plan' => [],
        'payments' => ['loan_id' => 'loans'],
        'payment_done' => ['payment_id' => 'payments'],
        'reminder_log' => ['payment_id' => 'payments'],
    ];

    /** Settings that are worked out again, or belong to one server. */
    private const SKIP_SETTINGS = ['app_url', 'reminders_checked', 'reminders_retry_at', 'reminders_error', 'smtp_pass'];

    /** ['user' => name, email, password hash, ..., 'tables' => [table => rows]] for one user. */
    public static function export(User $user): array
    {
        $tables = [];
        foreach (array_keys(self::TABLES) as $t) {
            $rows = SiteDb::select("SELECT * FROM `$t` WHERE user_id = ?".(SiteDb::getSchemaBuilder()->hasColumn($t, 'id') ? ' ORDER BY id' : ''), [$user->id]);
            foreach ($rows as &$r) {
                unset($r['user_id']);
            }
            if ($t === 'settings') {
                $rows = array_values(array_filter($rows, fn ($r) => ! in_array($r['k'], self::SKIP_SETTINGS, true)));
            }
            $tables[$t] = $rows;
        }

        return [
            'user' => ['name' => $user->name, 'email' => $user->email, 'password' => $user->getRawOriginal('password'),
                'created_at' => (string) $user->created_at, 'email_verified_at' => $user->email_verified_at ? (string) $user->email_verified_at : null],
            'tables' => $tables,
        ];
    }

    /**
     * Puts a snapshot back: the user (made if missing, found by email otherwise) gets exactly this plan data;
     * whatever plan data they had is replaced. Returns the user's id.
     */
    public static function restore(array $snapshot): int
    {
        $u = $snapshot['user'];
        $user = User::where('email', $u['email'])->first() ?? new User;
        $user->forceFill(['name' => $u['name'], 'email' => $u['email'], 'email_verified_at' => $u['email_verified_at'] ?? null]);
        $user->setRawAttributes(['password' => $u['password']] + $user->getAttributes()); // the stored hash, not hashed again
        if (! $user->exists && ! empty($u['created_at'])) {
            $user->created_at = $u['created_at'];
        }
        $user->save();
        $uid = (int) $user->id;

        Owner::as($uid, fn () => SiteDb::transaction(function () use ($uid, $snapshot) {
            foreach (array_reverse(array_keys(self::TABLES)) as $t) {
                SiteDb::table($t)->where('user_id', $uid)->delete();
            }
            $maps = [];
            foreach (self::TABLES as $t => $links) {
                foreach ($snapshot['tables'][$t] ?? [] as $row) {
                    $oldId = $row['id'] ?? null;
                    unset($row['id']);
                    foreach ($links as $col => $parent) {
                        if (isset($row[$col])) {
                            $row[$col] = $maps[$parent][$row[$col]] ?? null;
                        }
                    }
                    if (in_array(null, array_intersect_key($row, array_flip(['loan_id', 'lang_id', 'payment_id', 'from_id', 'to_id'])), true)) {
                        continue; // points at something that isn't in the snapshot
                    }
                    $row = ['user_id' => $uid] + $row;
                    if ($oldId !== null) {
                        $maps[$t][$oldId] = (int) SiteDb::table($t)->insertGetId($row);
                    } else {
                        SiteDb::table($t)->insert($row);
                    }
                }
            }
        }));
        Settings::flush();

        return $uid;
    }
}
