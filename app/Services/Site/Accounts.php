<?php

namespace App\Services\Site;

use App\Support\Site\Owner;
use App\Support\Site\SiteDb as DB;
use Illuminate\Support\HtmlString;

/*
 * Balances: where your money is (bank, mobile wallet, cash). Each account's balance =
 * its latest "set balance" (what you actually had on a date)
 * + income entries into it + money borrowed into it − cost entries and debt payments out of it + transfers in − transfers out,
 * counting the records added after that balance: dated after its day, or dated the same day and added after you
 * typed it (created_at). Account ids are this user's (checked when records are saved), so the sums need no user filter.
 */
class Accounts
{
    /** Active accounts with their balance on $asOf (default today) and the date of their last set balance. */
    public static function withBalance(?string $asOf = null): array
    {
        $asOf ??= today_ymd();
        $out = [];
        foreach (DB::select('SELECT * FROM accounts WHERE user_id = ? AND active = 1 ORDER BY sort, id', [uid()]) as $a) {
            $id = (int) $a['id'];
            $snap = DB::selectOne('SELECT d, amount, created_at FROM account_balances WHERE account_id = ? AND d <= ? ORDER BY d DESC, created_at DESC, id DESC LIMIT 1', [$id, $asOf]);
            $from = $snap['d'] ?? '0001-01-01';
            $at = $snap['created_at'] ?? '1970-01-01 00:00:01';
            $base = (float) ($snap['amount'] ?? 0);
            // SUM($what) FROM $table WHERE $where, for records after the balance and up to $asOf; $date is the record's date column
            $sum = fn (string $what, string $table, string $where, string $date = 'd') => (float) (DB::scalar(
                "SELECT SUM($what) FROM $table WHERE $where AND ($date > ? OR ($date = ? AND created_at > ?)) AND $date <= ?",
                [$id, $from, $from, $at, $asOf]) ?? 0);
            $in = $sum('amount', 'entries', "account_id = ? AND kind = 'income'")
                + $sum('amount', 'transfers', 'to_id = ?')
                + $sum('principal', 'loans', 'account_id = ?', 'opened'); // money borrowed into it
            $out_ = $sum('amount', 'entries', "account_id = ? AND kind = 'expense'")
                + $sum('amount', 'loan_moves', "account_id = ? AND kind = 'payment'")
                + $sum('amount', 'transfers', 'from_id = ?')
                + $sum('amount', 'lendings', 'account_id = ?', 'lent_on');
            $out[] = $a + ['balance' => $base + $in - $out_, 'set_on' => $snap['d'] ?? null, 'set_amount' => $snap ? $base : null, 'in' => $in, 'out' => $out_];
        }

        return $out;
    }

    public static function total(?string $asOf = null): float
    {
        return array_sum(array_column(self::withBalance($asOf), 'balance'));
    }

    public static function activeCount(): int
    {
        return Owner::table('accounts')->where('active', 1)->count();
    }

    /** Options for an "account" select: '' (none) plus each active account. */
    public static function options(?int $selected = null, string $none = '—'): HtmlString
    {
        $o = '<option value="">'.e($none).'</option>';
        foreach (DB::select('SELECT id, name FROM accounts WHERE user_id = ? AND active = 1 ORDER BY sort, id', [uid()]) as $a) {
            $o .= '<option value="'.(int) $a['id'].'"'.((int) $a['id'] === $selected ? ' selected' : '').'>'.e($a['name']).'</option>';
        }

        return new HtmlString($o);
    }

    /** Everything that moved money in or out of one of your accounts, newest first. */
    public static function activity(int $id, int $limit = 30): array
    {
        if (! Owner::owns('accounts', $id)) {
            return [];
        }

        return DB::select("SELECT * FROM (
            SELECT d, 'set' AS what, amount, note, NULL AS other FROM account_balances WHERE account_id = ?
            UNION ALL SELECT d, kind, amount, CONCAT(category, IF(note <> '', CONCAT(' · ', note), '')), NULL FROM entries WHERE account_id = ?
            UNION ALL SELECT m.d, 'loan', m.amount, CONCAT('Payment to ', l.lender), NULL FROM loan_moves m JOIN loans l ON l.id = m.loan_id WHERE m.account_id = ? AND m.kind = 'payment'
            UNION ALL SELECT t.d, 'out', t.amount, t.note, a.name FROM transfers t JOIN accounts a ON a.id = t.to_id WHERE t.from_id = ?
            UNION ALL SELECT t.d, 'in', t.amount, t.note, a.name FROM transfers t JOIN accounts a ON a.id = t.from_id WHERE t.to_id = ?
            UNION ALL SELECT lent_on, 'lent', amount, CONCAT('Lent to ', borrower), NULL FROM lendings WHERE account_id = ?
            UNION ALL SELECT opened, 'borrow', principal, CONCAT('Borrowed from ', lender), NULL FROM loans WHERE account_id = ? AND principal > 0
        ) x ORDER BY d DESC LIMIT ".(int) $limit, array_fill(0, 7, $id));
    }
}
