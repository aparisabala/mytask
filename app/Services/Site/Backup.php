<?php

namespace App\Services\Site;

use App\Support\Site\SiteDb as DB;

/** Downloads of your own data: spreadsheets (CSV) and a .sql file of your rows. */
class Backup
{
    public const EXPORTS = [
        'entries' => ['SELECT d AS date, kind, category, amount, note FROM entries WHERE user_id = ? ORDER BY d, id', 'income-expenses'],
        'loans' => ['SELECT l.lender, m.d AS date, m.kind, m.amount, m.interest, m.amount - m.interest AS principal, m.note FROM loan_moves m JOIN loans l ON l.id = m.loan_id WHERE m.user_id = ? ORDER BY m.d, m.id', 'loan-payments'],
        'jobs' => ['SELECT d AS date, company, role, channel, status, rate, next_step FROM job_applications WHERE user_id = ? ORDER BY d, id', 'applications'],
        'tasks' => ["SELECT m AS month, text AS task, CASE done WHEN 1 THEN 'yes' ELSE 'no' END AS done, done_at FROM tasks WHERE user_id = ? ORDER BY m, sort, id", 'tasks'],
    ];

    /** Your tables, parents before the rows that point at them. */
    public const TABLES = ['settings', 'tasks', 'reviews', 'accounts', 'account_balances', 'entries', 'loans', 'loan_moves', 'transfers',
        'lendings', 'job_applications', 'languages', 'lang_stages', 'lang_tasks', 'study_log', 'income_plan', 'payments', 'payment_done', 'reminder_log'];

    /** Writes one CSV export (with a BOM so Excel reads UTF-8). */
    public static function csv(string $what, $out): void
    {
        $rows = DB::select(self::EXPORTS[$what][0], [uid()]);
        fwrite($out, "\xEF\xBB\xBF");
        if ($rows) {
            fputcsv($out, array_keys($rows[0]));
        }
        foreach ($rows as $r) {
            fputcsv($out, $r);
        }
    }

    /**
     * Every row of yours, as REPLACE statements (the saved mail password is left out). Importing the file
     * into this app's database (phpMyAdmin → Import) puts your data back as it was when you downloaded it.
     */
    public static function dump($out): void
    {
        $pdo = DB::getPdo();
        fwrite($out, '-- Steady Ground: your data, '.date('Y-m-d H:i')."\n-- Restore: import this file into the app's database (phpMyAdmin → Import).\n\n"
            ."SET NAMES utf8mb4;\nSET FOREIGN_KEY_CHECKS = 0;\n\n");
        foreach (self::TABLES as $t) {
            $batch = [];
            foreach (DB::select("SELECT * FROM `$t` WHERE user_id = ?".($t === 'settings' ? " AND k <> 'smtp_pass'" : ''), [uid()]) as $r) {
                $cols ??= '(`'.implode('`, `', array_keys($r)).'`)';
                $batch[] = '('.implode(', ', array_map(fn ($v) => $v === null ? 'NULL' : (is_int($v) || is_float($v) ? var_export($v, true) : $pdo->quote((string) $v)), $r)).')';
                if (count($batch) === 200) {
                    fwrite($out, "REPLACE INTO `$t` $cols VALUES\n".implode(",\n", $batch).";\n");
                    $batch = [];
                }
            }
            if ($batch) {
                fwrite($out, "REPLACE INTO `$t` $cols VALUES\n".implode(",\n", $batch).";\n\n");
            }
            unset($cols);
        }
        fwrite($out, "SET FOREIGN_KEY_CHECKS = 1;\n");
    }
}
