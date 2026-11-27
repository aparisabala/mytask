<?php

namespace App\Console\Commands\Site;

use App\Models\User;
use App\Services\Site\Backup;
use App\Support\Site\Owner;
use App\Support\Site\SiteDb as DB;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Schema;
use Throwable;

/**
 * Moves the data of the old single-plan app (oldMyTask, MySQL database "steady_ground") into one account here.
 * The account's plan data is replaced; the old database is only read. Run it once, after signing up:
 *
 *   php artisan site:import-legacy you@example.com
 */
class ImportLegacy extends Command
{
    protected $signature = 'site:import-legacy
        {email : the account (already signed up) that gets the old data}
        {--database=steady_ground : the old app\'s MySQL database, on the same server}
        {--force : don\'t ask before replacing the account\'s data}';

    protected $description = 'Copy the old Steady Ground database (oldMyTask) into one site account';

    /** Settings that only made sense in the old app, or are worked out again here. */
    private const SKIP_SETTINGS = ['schema_version', 'langs_seeded', 'app_url', 'reminders_checked', 'reminders_retry_at', 'reminders_error'];

    /** old table => [new table, [column => id map it points to], id map this table fills]. Parents first. */
    private const TABLES = [
        'tasks' => ['tasks', [], null],
        'reviews' => ['reviews', [], null],
        'accounts' => ['accounts', [], 'accounts'],
        'account_balances' => ['account_balances', ['account_id' => 'accounts'], null],
        'entries' => ['entries', ['account_id' => 'accounts'], null],
        'loans' => ['loans', [], 'loans'],
        'loan_moves' => ['loan_moves', ['loan_id' => 'loans', 'account_id' => 'accounts'], null],
        'transfers' => ['transfers', ['from_id' => 'accounts', 'to_id' => 'accounts'], null],
        'lendings' => ['lendings', ['account_id' => 'accounts'], null],
        'jobs' => ['job_applications', [], null],
        'languages' => ['languages', [], 'languages'],
        'lang_stages' => ['lang_stages', ['lang_id' => 'languages'], null],
        'lang_tasks' => ['lang_tasks', ['lang_id' => 'languages'], null],
        'study_log' => ['study_log', ['lang_id' => 'languages'], null],
        'income_plan' => ['income_plan', [], null],
        'payments' => ['payments', ['loan_id' => 'loans'], 'payments'],
        'payment_done' => ['payment_done', ['payment_id' => 'payments'], null],
        'reminder_log' => ['reminder_log', ['payment_id' => 'payments'], null],
    ];

    public function handle(): int
    {
        $user = User::where('email', strtolower(trim((string) $this->argument('email'))))->first();
        if (! $user) {
            $this->error('No account with that email. Sign up on the site first, then run this again.');

            return self::FAILURE;
        }
        $db = (string) $this->option('database');
        if (! preg_match('/^\w+$/', $db)) {
            $this->error('Database name may only contain letters, digits and _.');

            return self::FAILURE;
        }
        config(['database.connections.legacy' => ['database' => $db] + config('database.connections.'.config('database.default'))]);
        try {
            $old = DB::getDatabaseName() === $db ? null : app('db')->connection('legacy');
            $old?->getPdo();
        } catch (Throwable $e) {
            $this->error("Can't open the old database '$db': ".$e->getMessage());

            return self::FAILURE;
        }
        if (! $old) {
            $this->error('The old database is this app\'s own database. Point --database at the old app\'s database.');

            return self::FAILURE;
        }
        $oldTables = array_map('strval', array_column(array_map(fn ($r) => array_values((array) $r), $old->select('SHOW TABLES')), 0));
        if (! in_array('months', $oldTables, true)) {
            $this->error("'$db' doesn't look like the old Steady Ground database (no months table).");

            return self::FAILURE;
        }
        if (! $this->option('force') && ! $this->confirm("Replace all plan data of {$user->email} with the data in '$db'?")) {
            return self::FAILURE;
        }

        try {
            Owner::as((int) $user->id, fn () => DB::transaction(fn () => $this->copy($old, $oldTables)));
        } catch (Throwable $e) {
            $this->error('Stopped, nothing changed: '.$e->getMessage());

            return self::FAILURE;
        }
        $this->info("Done. {$user->email} now has the old app's plan.");

        return self::SUCCESS;
    }

    private function copy($old, array $oldTables): void
    {
        $uid = Owner::id();
        // Clear this account's plan data (children are removed with their parents).
        foreach (array_reverse(Backup::TABLES) as $t) {
            DB::table($t)->where('user_id', $uid)->delete();
        }

        $n = 0;
        foreach ($old->select('SELECT k, v FROM settings') as $r) {
            $r = (array) $r;
            if (! in_array($r['k'], self::SKIP_SETTINGS, true)) {
                DB::table('settings')->insert(['user_id' => $uid, 'k' => $r['k'], 'v' => $r['v']]);
                $n++;
            }
        }
        $this->line(str_pad('settings', 18)." $n rows");

        $maps = [];
        foreach (self::TABLES as $from => [$to, $fks, $fills]) {
            if (! in_array($from, $oldTables, true)) {
                $this->line(str_pad($from, 18).' not in the old database, skipped');

                continue;
            }
            $cols = array_flip(Schema::getColumnListing($to));
            $n = $skipped = 0;
            foreach ($old->select("SELECT * FROM `$from`") as $r) {
                $r = (array) $r;
                $oldId = $r['id'] ?? null;
                unset($r['id']);
                foreach ($fks as $col => $map) {
                    if (! isset($r[$col])) {
                        continue;
                    }
                    $r[$col] = $maps[$map][$r[$col]] ?? null;
                }
                if (in_array(null, array_intersect_key($r, array_flip(['loan_id', 'lang_id', 'payment_id', 'from_id', 'to_id'])), true)) {
                    $skipped++; // points at something that no longer exists

                    continue;
                }
                $row = ['user_id' => $uid] + array_intersect_key($r, $cols);
                if ($fills) {
                    $maps[$fills][$oldId] = (int) DB::table($to)->insertGetId($row);
                } else {
                    DB::table($to)->insert($row);
                }
                $n++;
            }
            $this->line(str_pad($from, 18)." $n rows".($skipped ? ", $skipped skipped" : ''));
        }
    }
}
