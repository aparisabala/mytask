<?php

namespace App\Services\Site;

use App\Support\Site\SiteDb as DB;
use DateTimeImmutable;

/** Debts: balances, unpaid interest that adds up, the month-by-month sheet. */
class Loans
{
    /** Loans that exist on $asOf (default today) with their balance then, highest rate first. */
    public static function withBalance(?string $asOf = null): array
    {
        $d = $asOf ?? today_ymd();

        return DB::select("SELECT l.*, l.principal
            + COALESCE((SELECT SUM(amount) FROM loan_moves WHERE loan_id = l.id AND kind = 'charge' AND d <= ?), 0)
            - COALESCE((SELECT SUM(amount - interest) FROM loan_moves WHERE loan_id = l.id AND kind = 'payment' AND d <= ?), 0) AS balance
            FROM loans l WHERE l.user_id = ? AND l.opened <= ? ORDER BY l.rate DESC, balance DESC", [$d, $d, uid(), $d]);
    }

    /** One of your loans' balance at the end of a day: starting amount + additions − principal paid. */
    public static function balance(int $id, string $asOf): float
    {
        return (float) DB::scalar("SELECT l.principal
            + COALESCE((SELECT SUM(amount) FROM loan_moves WHERE loan_id = l.id AND kind = 'charge' AND d <= ?), 0)
            - COALESCE((SELECT SUM(amount - interest) FROM loan_moves WHERE loan_id = l.id AND kind = 'payment' AND d <= ?), 0)
            FROM loans l WHERE l.id = ? AND l.user_id = ?", [$asOf, $asOf, $id, uid()]);
    }

    /** Interest due this month on a loan, and how much of it has been paid so far. */
    public static function interestThisMonth(array $loan): array
    {
        $first = date('Y-m-01');
        $due = round(max(0, self::balance((int) $loan['id'], date('Y-m-d', strtotime("$first -1 day")))) * $loan['rate'] / 100, 2);
        $paid = (float) (DB::scalar("SELECT SUM(interest) FROM loan_moves WHERE user_id = ? AND loan_id = ? AND kind = 'payment' AND d >= ?", [uid(), $loan['id'], $first]) ?? 0);

        return [$due, $paid];
    }

    /**
     * For loans marked "compounds": at the end of each finished calendar month, the interest due on the balance
     * at the start of that month, minus the interest part of payments made during it, is added to the balance
     * as an automatic record dated the month's last day. Interest starts with the first full month after "owed as of".
     * Months already charged are kept (a later rate change doesn't rewrite them); pass $from (a date) to
     * recalculate that month and every later one, e.g. after a payment for that month is recorded or deleted.
     * $until defaults to the last day of last month. Returns how many records were added.
     */
    public static function applyInterest(?int $loanId = null, ?string $from = null, ?string $until = null): int
    {
        $until ??= date('Y-m-d', strtotime(date('Y-m-01').' -1 day'));
        $uid = uid();
        $sql = 'SELECT * FROM loans WHERE user_id = ? AND compounds = 1'.($loanId ? ' AND id = ?' : '');
        $added = 0;
        foreach (DB::select($sql, $loanId ? [$uid, $loanId] : [$uid]) as $l) {
            $id = (int) $l['id'];
            if ($from !== null) {
                DB::delete('DELETE FROM loan_moves WHERE loan_id = ? AND auto = 1 AND d >= ?', [$id, date('Y-m-t', strtotime($from))]);
            }
            $done = array_flip(array_column(DB::select('SELECT d FROM loan_moves WHERE loan_id = ? AND auto = 1', [$id]), 'd'));
            $opened = new DateTimeImmutable($l['opened']);
            $m = $opened->format('j') === '1' ? $opened : $opened->modify('first day of next month');
            for (; $m->format('Y-m-t') <= $until; $m = $m->modify('first day of next month')) {
                $end = $m->format('Y-m-t');
                if (isset($done[$end])) {
                    continue;
                }
                $due = round(max(0, self::balance($id, $m->modify('-1 day')->format('Y-m-d'))) * $l['rate'] / 100, 2);
                $paid = (float) (DB::scalar("SELECT SUM(interest) FROM loan_moves WHERE loan_id = ? AND kind = 'payment' AND d BETWEEN ? AND ?", [$id, $m->format('Y-m-d'), $end]) ?? 0);
                $unpaid = round($due - $paid, 2);
                if ($unpaid < 0.01) {
                    continue;
                }
                DB::insert("INSERT INTO loan_moves(user_id, loan_id, d, kind, amount, note, auto) VALUES (?, ?, ?, 'charge', ?, ?, 1)",
                    [$uid, $id, $end, $unpaid, 'Unpaid interest for '.$m->format('M Y')]);
                $added++;
            }
        }

        return $added;
    }

    /** Total owed on a date, from the Debt sheet. Zero when no debts are entered. */
    public static function total(?string $asOf = null): float
    {
        $t = 0.0;
        foreach (self::withBalance($asOf) as $l) {
            $t += max(0, (float) $l['balance']);
        }

        return $t;
    }

    /** Interest a month costs at today's balances. */
    public static function interestNow(array $loans): float
    {
        $t = 0.0;
        foreach ($loans as $l) {
            $t += max(0, (float) $l['balance']) * $l['rate'] / 100;
        }

        return $t;
    }

    /**
     * Debt sheet for one plan year (1–3): per loan and month, money paid, interest, amounts added,
     * and the balance at month end (to today for the current month; none for future months).
     * Records dated before the plan start count in month 1, as everywhere else.
     */
    public static function sheet(int $year): array
    {
        $first = ($year - 1) * 12 + 1;
        $months = range($first, $first + 11);
        $loans = DB::select('SELECT * FROM loans WHERE user_id = ? ORDER BY rate DESC, id', [uid()]);
        $flow = [];
        foreach (DB::select('SELECT loan_id, d, kind, amount, interest FROM loan_moves WHERE user_id = ?', [uid()]) as $r) {
            $m = max(1, month_of_date($r['d']));
            if ($m < $first || $m > $first + 11) {
                continue;
            }
            $f = $flow[$r['loan_id']][$m] ?? ['paid' => 0.0, 'interest' => 0.0, 'added' => 0.0];
            if ($r['kind'] === 'payment') {
                $f['paid'] += $r['amount'];
                $f['interest'] += $r['interest'];
            } else {
                $f['added'] += $r['amount'];
            }
            $flow[$r['loan_id']][$m] = $f;
        }
        $bal = [];
        foreach ($months as $m) {
            if ($m > 1 && month_start($m)->format('Y-m-d') > today_ymd()) {
                break;
            }
            foreach (self::withBalance(min(month_end($m)->format('Y-m-d'), today_ymd())) as $l) {
                $bal[$l['id']][$m] = max(0.0, (float) $l['balance']);
            }
        }

        return compact('months', 'loans', 'flow', 'bal');
    }
}
