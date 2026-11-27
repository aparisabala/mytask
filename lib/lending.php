<?php
declare(strict_types=1);

/*
 * Money you lent to others. Simple interest: what comes back = amount + amount × rate% × months (from the day you lent
 * it to the agreed return date). Until it is returned, the expected amount counts as uncertain ("future") income in
 * the return month, so it moves the debt-free date. Marking it returned records the real amount as income.
 */

/** Whole and part months between two dates (days after the last full month count as /30). */
function months_between(string $from, string $to): float
{
    $a = new DateTimeImmutable($from); $b = new DateTimeImmutable($to);
    if ($b <= $a) return 0.0;
    $full = ((int)$b->format('Y') - (int)$a->format('Y')) * 12 + (int)$b->format('n') - (int)$a->format('n');
    if ((int)$b->format('j') < (int)$a->format('j')) $full--;
    $mark = $a->modify("+$full months");
    return $full + max(0, (int)$mark->diff($b)->format('%a')) / 30;
}

function lend_expected(array $l): float
{
    return round((float)$l['amount'] * (1 + (float)$l['rate'] / 100 * months_between($l['lent_on'], $l['due'])), 2);
}

/** All lendings with the expected amount and days to the return date (negative = late). Open ones first. */
function lendings(bool $openOnly = false): array
{
    $rows = all('SELECT l.*, a.name AS account FROM lendings l LEFT JOIN accounts a ON a.id = l.account_id'
        . ($openOnly ? ' WHERE l.returned_on IS NULL' : '') . ' ORDER BY l.returned_on IS NOT NULL, l.due, l.id');
    foreach ($rows as &$r) { $r['expected'] = lend_expected($r); $r['days'] = days_between(today(), $r['due']); }
    return $rows;
}

/** Expected returns per plan month (1–36), open lendings only, for the model. Late ones count in the current month. */
function lend_returns_by_month(): array
{
    $out = array_fill(1, 36, 0.0);
    $cm = current_month();
    foreach (lendings(true) as $l) {
        $m = max($cm, month_of_date($l['due']));
        if ($m >= 1 && $m <= 36) $out[$m] += $l['expected'];
    }
    return $out;
}
