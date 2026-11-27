<?php

namespace App\Services\Site;

use App\Support\Site\SiteDb as DB;
use DateTimeImmutable;

/*
 * Money you lent to others. Simple interest: what comes back = amount + amount × rate% × months (from the day you lent
 * it to the agreed return date). Until it is returned, the expected amount counts as uncertain ("future") income in
 * the return month, so it moves the debt-free date. Marking it returned records the real amount as income.
 */
class Lending
{
    /** Whole and part months between two dates (days after the last full month count as /30). */
    public static function monthsBetween(string $from, string $to): float
    {
        $a = new DateTimeImmutable($from);
        $b = new DateTimeImmutable($to);
        if ($b <= $a) {
            return 0.0;
        }
        $full = ((int) $b->format('Y') - (int) $a->format('Y')) * 12 + (int) $b->format('n') - (int) $a->format('n');
        if ((int) $b->format('j') < (int) $a->format('j')) {
            $full--;
        }
        $mark = $a->modify("+$full months");

        return $full + max(0, (int) $mark->diff($b)->format('%a')) / 30;
    }

    public static function expected(array $l): float
    {
        return round((float) $l['amount'] * (1 + (float) $l['rate'] / 100 * self::monthsBetween($l['lent_on'], $l['due'])), 2);
    }

    /** All lendings with the expected amount and days to the return date (negative = late). Open ones first. */
    public static function all(bool $openOnly = false): array
    {
        $rows = DB::select('SELECT l.*, a.name AS account FROM lendings l LEFT JOIN accounts a ON a.id = l.account_id WHERE l.user_id = ?'
            .($openOnly ? ' AND l.returned_on IS NULL' : '').' ORDER BY l.returned_on IS NOT NULL, l.due, l.id', [uid()]);
        foreach ($rows as &$r) {
            $r['expected'] = self::expected($r);
            $r['days'] = days_between(today_ymd(), $r['due']);
        }

        return $rows;
    }

    /** Expected returns per plan month (1–36), open lendings only, for the model. Late ones count in the current month. */
    public static function returnsByMonth(): array
    {
        $out = array_fill(1, 36, 0.0);
        $cm = current_month();
        foreach (self::all(true) as $l) {
            $m = max($cm, month_of_date($l['due']));
            if ($m >= 1 && $m <= 36) {
                $out[$m] += $l['expected'];
            }
        }

        return $out;
    }
}
