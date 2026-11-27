<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/*
 * Site app: a debt can say which account the borrowed money went into (cash, bank, wallet). That account's
 * balance then goes up by the amount on the day it was borrowed. Empty = not into an account (an older debt).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            return;
        }
        DB::statement('ALTER TABLE loans ADD COLUMN account_id INT NULL AFTER opened, ADD CONSTRAINT loans_account_id_foreign FOREIGN KEY (account_id) REFERENCES accounts(id) ON DELETE SET NULL');
    }

    public function down(): void
    {
        if (! in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            return;
        }
        DB::statement('ALTER TABLE loans DROP FOREIGN KEY loans_account_id_foreign, DROP COLUMN account_id');
    }
};
