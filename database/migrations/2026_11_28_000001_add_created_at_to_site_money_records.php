<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/*
 * Site app: when each money record was added, so an account's balance counts everything added after you typed
 * that balance, even on the same day (before, records dated the same day as the balance were left out).
 *
 * Balances that already existed are treated as typed at the start of their day, so records already saved for
 * that day count.
 */
return new class extends Migration
{
    private const TABLES = ['account_balances', 'entries', 'transfers', 'loan_moves', 'lendings', 'loans'];

    public function up(): void
    {
        if (! in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            return;
        }
        foreach (self::TABLES as $t) {
            DB::statement("ALTER TABLE `$t` ADD COLUMN created_at TIMESTAMP(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6)");
        }
        DB::statement('UPDATE account_balances SET created_at = TIMESTAMP(d)');
    }

    public function down(): void
    {
        if (! in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            return;
        }
        foreach (self::TABLES as $t) {
            DB::statement("ALTER TABLE `$t` DROP COLUMN created_at");
        }
    }
};
