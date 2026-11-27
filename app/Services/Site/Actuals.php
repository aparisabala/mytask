<?php

namespace App\Services\Site;

use App\Support\Site\SiteDb as DB;

/** What actually happened: income, costs and debt payments per plan month. */
class Actuals
{
    public static function month(int $m): array
    {
        [$a, $b] = data_range($m);
        $sum = fn (string $sql) => (float) (DB::scalar($sql, [uid(), $a, $b]) ?? 0);
        $income = $sum("SELECT SUM(amount) FROM entries WHERE user_id = ? AND kind = 'income' AND d BETWEEN ? AND ?");
        $expense = $sum("SELECT SUM(amount) FROM entries WHERE user_id = ? AND kind = 'expense' AND d BETWEEN ? AND ?");
        $paid = $sum("SELECT SUM(amount) FROM loan_moves WHERE user_id = ? AND kind = 'payment' AND d BETWEEN ? AND ?");
        $interest = $sum("SELECT SUM(interest) FROM loan_moves WHERE user_id = ? AND kind = 'payment' AND d BETWEEN ? AND ?");
        $started = month_start($m)->format('Y-m-d') <= today_ymd() || $m === 1;
        $debt = $started ? Loans::total(min($b, today_ymd())) : null;

        return compact('income', 'expense', 'paid', 'interest', 'debt') + ['principal' => $paid - $interest, 'net' => $income - $expense - $paid, 'started' => $started];
    }

    public static function categoryTotals(string $kind, string $from, string $to): array
    {
        return DB::select('SELECT category, SUM(amount) AS total FROM entries WHERE user_id = ? AND kind = ? AND d BETWEEN ? AND ? GROUP BY category ORDER BY total DESC', [uid(), $kind, $from, $to]);
    }

    /** Income and cost entries with their account name. */
    public static function entries(?string $from = null, ?string $to = null, ?int $limit = null): array
    {
        $sql = 'SELECT e.*, a.name AS account FROM entries e LEFT JOIN accounts a ON a.id = e.account_id WHERE e.user_id = ?'
            .($from !== null ? ' AND e.d BETWEEN ? AND ?' : '').' ORDER BY e.d DESC, e.id DESC'.($limit ? ' LIMIT '.(int) $limit : '');

        return DB::select($sql, $from !== null ? [uid(), $from, $to] : [uid()]);
    }

    public static function paidToLenders(): array
    {
        return [
            (float) (DB::scalar("SELECT SUM(amount) FROM loan_moves WHERE user_id = ? AND kind = 'payment'", [uid()]) ?? 0),
            (float) (DB::scalar("SELECT SUM(interest) FROM loan_moves WHERE user_id = ? AND kind = 'payment'", [uid()]) ?? 0),
        ];
    }
}
