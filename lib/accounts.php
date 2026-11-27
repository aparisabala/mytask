<?php
declare(strict_types=1);

/*
 * Balances: where your money is (bank, mobile wallet, cash). Each account's balance =
 * its latest "set balance" (what you actually had on a date)
 * + income entries into it − cost entries and debt payments out of it + transfers in − transfers out,
 * counting only records dated AFTER that balance date (same-day records are assumed to be in the balance you typed).
 */

const ACCOUNT_KINDS = ['bank' => 'Bank', 'mobile' => 'Mobile wallet', 'cash' => 'Cash', 'other' => 'Other'];
const ACCOUNT_SUGGESTIONS = ['BRAC Bank', 'Dutch-Bangla Bank', 'City Bank', 'Islami Bank', 'bKash', 'Nagad', 'Rocket', 'Upay', 'Cash in hand', 'Savings at home'];

/** Active accounts with their balance on $asOf (default today) and the date of their last set balance. */
function accounts_with_balance(?string $asOf = null): array
{
    $asOf ??= today();
    $out = [];
    foreach (all('SELECT * FROM accounts WHERE active = 1 ORDER BY sort, id') as $a) {
        $id = (int)$a['id'];
        $snap = one('SELECT d, amount FROM account_balances WHERE account_id = ? AND d <= ? ORDER BY d DESC, id DESC LIMIT 1', [$id, $asOf]);
        $from = $snap['d'] ?? '0001-01-01';
        $base = (float)($snap['amount'] ?? 0);
        $sum = fn(string $sql) => (float)(val($sql, [$id, $from, $asOf]) ?? 0);
        $in = $sum("SELECT SUM(amount) FROM entries WHERE account_id = ? AND kind = 'income' AND d > ? AND d <= ?")
            + $sum('SELECT SUM(amount) FROM transfers WHERE to_id = ? AND d > ? AND d <= ?');
        $out_ = $sum("SELECT SUM(amount) FROM entries WHERE account_id = ? AND kind = 'expense' AND d > ? AND d <= ?")
            + $sum("SELECT SUM(amount) FROM loan_moves WHERE account_id = ? AND kind = 'payment' AND d > ? AND d <= ?")
            + $sum('SELECT SUM(amount) FROM transfers WHERE from_id = ? AND d > ? AND d <= ?')
            + $sum('SELECT SUM(amount) FROM lendings WHERE account_id = ? AND lent_on > ? AND lent_on <= ?');
        $out[] = $a + ['balance' => $base + $in - $out_, 'set_on' => $snap['d'] ?? null, 'set_amount' => $snap ? $base : null, 'in' => $in, 'out' => $out_];
    }
    return $out;
}

function total_balance(?string $asOf = null): float
{
    return array_sum(array_column(accounts_with_balance($asOf), 'balance'));
}

/** Options for an "account" select: '' (none) plus each active account. */
function account_options(?int $selected = null, string $none = '—'): string
{
    $o = '<option value="">' . h($none) . '</option>';
    foreach (all('SELECT id, name FROM accounts WHERE active = 1 ORDER BY sort, id') as $a) {
        $o .= '<option value="' . (int)$a['id'] . '"' . ((int)$a['id'] === $selected ? ' selected' : '') . '>' . h($a['name']) . '</option>';
    }
    return $o;
}

/** A posted account id, or null when none was chosen. Rejects unknown ids. */
function in_account(string $k = 'account_id'): ?int
{
    $v = (int)($_POST[$k] ?? 0);
    if ($v <= 0) return null;
    if (!one('SELECT id FROM accounts WHERE id = ? AND active = 1', [$v])) throw new InvalidArgumentException('Unknown account.');
    return $v;
}

/** Everything that moved money in or out of one account, newest first. */
function account_activity(int $id, int $limit = 30): array
{
    return all("SELECT * FROM (
        SELECT d, 'set' AS what, amount, note, NULL AS other FROM account_balances WHERE account_id = :a
        UNION ALL SELECT d, kind, amount, CONCAT(category, IF(note <> '', CONCAT(' · ', note), '')), NULL FROM entries WHERE account_id = :a
        UNION ALL SELECT m.d, 'loan', m.amount, CONCAT('Payment to ', l.lender), NULL FROM loan_moves m JOIN loans l ON l.id = m.loan_id WHERE m.account_id = :a AND m.kind = 'payment'
        UNION ALL SELECT t.d, 'out', t.amount, t.note, a.name FROM transfers t JOIN accounts a ON a.id = t.to_id WHERE t.from_id = :a
        UNION ALL SELECT t.d, 'in', t.amount, t.note, a.name FROM transfers t JOIN accounts a ON a.id = t.from_id WHERE t.to_id = :a
        UNION ALL SELECT lent_on, 'lent', amount, CONCAT('Lent to ', borrower), NULL FROM lendings WHERE account_id = :a
    ) x ORDER BY d DESC LIMIT " . (int)$limit, ['a' => $id]);
}
