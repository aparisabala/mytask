<?php

namespace App\Http\Controllers\Site\Actions;

use App\Exceptions\Site\UserError;
use App\Http\Controllers\Site\SiteController;
use App\Services\Site\Loans;
use App\Support\Site\Input;
use App\Support\Site\Owner;
use App\Support\Site\SiteDb as DB;

/** Debts: loans, payments and additions, the all-debts payment sheet, money lent out, simulator assumptions. */
class DebtActions extends SiteController
{
    public function addLoan()
    {
        $id = Owner::insertGetId('loans', ['lender' => Input::str('lender', 100, true), 'principal' => Input::num('principal', 0),
            'rate' => Input::num('rate', 0, 100), 'opened' => Input::date('opened'), 'account_id' => Input::account(),
            'relationship' => Input::str('relationship', 100), 'notes' => Input::str('notes', 1000), 'compounds' => Input::has('compounds') ? 1 : 0]);
        Loans::applyInterest($id);
        $into = DB::scalar('SELECT a.name FROM loans l JOIN accounts a ON a.id = l.account_id WHERE l.id = ?', [$id]);

        return $this->done($into ? "Loan added, and the money is in $into." : 'Loan added.');
    }

    public function updateLoan()
    {
        $id = Input::own('loans');
        $compounds = Input::has('compounds') ? 1 : 0;
        $changes = ['lender' => Input::str('lender', 100, true), 'rate' => Input::num('rate', 0, 100),
            'relationship' => Input::str('relationship', 100), 'notes' => Input::str('notes', 1000), 'compounds' => $compounds];
        if (Input::has('account_id')) { // only shown once you have accounts
            $changes['account_id'] = Input::account();
        }
        Owner::table('loans')->where('id', $id)->update($changes);
        if (! $compounds) {
            DB::delete('DELETE FROM loan_moves WHERE user_id = ? AND loan_id = ? AND auto = 1', [uid(), $id]); // the automatic interest records only exist for compounding loans
        }
        Loans::applyInterest($id);

        return $this->done('Loan updated.');
    }

    public function deleteLoan()
    {
        Owner::table('loans')->where('id', Input::id())->delete();

        return $this->done('Loan and its history deleted.');
    }

    public function addMove()
    {
        $kind = Input::raw('kind') === 'charge' ? 'charge' : 'payment';
        $amount = Input::num('amount', 0.01);
        $interest = $kind === 'payment' ? (Input::num('interest', 0, null, false) ?? 0.0) : 0.0;
        if ($interest > $amount) {
            throw new UserError('The interest part cannot be more than the payment.');
        }
        $loanId = Input::own('loans', 'loan_id', 'Unknown loan.');
        $d = Input::date();
        Owner::insert('loan_moves', ['loan_id' => $loanId, 'd' => $d, 'kind' => $kind, 'amount' => $amount, 'interest' => $interest,
            'note' => Input::str('note', 200), 'account_id' => $kind === 'payment' ? Input::account() : null]);
        Loans::applyInterest($loanId, $d);

        return $this->done($kind === 'payment' ? 'Payment recorded.' : 'Added to the loan balance.');
    }

    /** One row per loan: paid, interest part (blank = the month's interest, capped at the payment), added to balance. */
    public function saveSheet()
    {
        $d = Input::date();
        $note = Input::str('note', 200);
        $acct = Input::account(); // which account the payments came out of (optional)
        $num = function (string $k, string $what, string $lender): ?float {
            $raw = trim(Input::raw($k));
            if ($raw === '') {
                return null;
            }
            if (! is_numeric($raw) || (float) $raw < 0) {
                throw new UserError("$lender: $what must be a number of 0 or more.");
            }

            return (float) $raw;
        };
        $saved = DB::transaction(function () use ($d, $note, $acct, $num) {
            $saved = 0;
            $uid = uid();
            $balance = array_column(Loans::withBalance($d), 'balance', 'id');
            foreach (DB::select('SELECT * FROM loans WHERE user_id = ?', [$uid]) as $l) {
                $id = (int) $l['id'];
                $who = $l['lender'];
                $paid = $num("paid_$id", 'the payment', $who);
                $int = $num("int_$id", 'the interest', $who);
                $added = $num("add_$id", 'the amount added', $who);
                if (($paid > 0 || $int > 0 || $added > 0) && ! isset($balance[$id])) {
                    throw new UserError("$who: this debt starts on {$l['opened']}, after the date you chose.");
                }
                if ($paid > 0) {
                    $int ??= min($paid, round(max(0, (float) $balance[$id]) * $l['rate'] / 100, 2));
                    if ($int > $paid) {
                        throw new UserError("$who: the interest part cannot be more than the payment.");
                    }
                    DB::insert("INSERT INTO loan_moves(user_id, loan_id, d, kind, amount, interest, note, account_id) VALUES (?, ?, ?, 'payment', ?, ?, ?, ?)", [$uid, $id, $d, $paid, $int, $note, $acct]);
                    $saved++;
                } elseif ($int > 0) {
                    throw new UserError("$who: enter the payment as well as its interest part.");
                }
                if ($added > 0) {
                    DB::insert("INSERT INTO loan_moves(user_id, loan_id, d, kind, amount, note) VALUES (?, ?, ?, 'charge', ?, ?)", [$uid, $id, $d, $added, $note]);
                    $saved++;
                }
            }
            if ($saved === 0) {
                throw new UserError('Nothing to save. Enter at least one amount.');
            }
            Loans::applyInterest(null, $d); // a payment in a finished month changes that month's unpaid interest

            return $saved;
        });

        return $this->done($saved === 1 ? '1 record saved.' : "$saved records saved.");
    }

    public function deleteMove()
    {
        $mv = DB::selectOne('SELECT * FROM loan_moves WHERE user_id = ? AND id = ?', [uid(), Input::id()]);
        if (! $mv) {
            return $this->done('Already deleted.');
        }
        if ($mv['auto']) {
            throw new UserError('Unpaid interest is added automatically. To remove it, record the interest payment for that month, or untick “Unpaid interest is added” on the loan.');
        }
        Owner::table('loan_moves')->where('id', $mv['id'])->delete();
        Loans::applyInterest((int) $mv['loan_id'], $mv['d']);

        return $this->done('Record deleted.');
    }

    /* ---- money you lent ---- */

    public function addLending()
    {
        $lent = Input::date('lent_on');
        $due = Input::date('due');
        if ($due < $lent) {
            throw new UserError('The return date must be on or after the day you lent it.');
        }
        Owner::insert('lendings', ['borrower' => Input::str('borrower', 100, true), 'amount' => Input::num('amount', 0.01),
            'rate' => Input::num('rate', 0, 100, false) ?? 0.0, 'lent_on' => $lent, 'due' => $due, 'account_id' => Input::account(), 'note' => Input::str('note', 200)]);

        return $this->done('Added. The expected return now counts in your debt-free date.');
    }

    public function lendingReturned()
    {
        $l = DB::selectOne('SELECT * FROM lendings WHERE user_id = ? AND id = ? AND returned_on IS NULL', [uid(), Input::id()]);
        if (! $l) {
            throw new UserError('Already marked as returned.');
        }
        $d = Input::date();
        $amount = Input::num('amount', 0.01);
        $acct = Input::account();
        DB::transaction(function () use ($l, $d, $amount, $acct) {
            Owner::table('lendings')->where('id', $l['id'])->update(['returned_on' => $d, 'returned_amount' => $amount]);
            Owner::insert('entries', ['d' => $d, 'kind' => 'income', 'category' => 'Money returned to me', 'amount' => $amount, 'note' => 'From '.$l['borrower'], 'account_id' => $acct]);
        });

        return $this->done('Marked as returned and added to this month’s income.');
    }

    public function lendingDue()
    {
        $l = DB::selectOne('SELECT * FROM lendings WHERE user_id = ? AND id = ?', [uid(), Input::id()]);
        if (! $l) {
            throw new UserError('Not found.');
        }
        $due = Input::date('due');
        if ($due < $l['lent_on']) {
            throw new UserError('The return date must be on or after the day you lent it.');
        }
        Owner::table('lendings')->where('id', $l['id'])->update(['due' => $due]);

        return $this->done('Return date changed to '.date('j M Y', strtotime($due)).'.');
    }

    public function deleteLending()
    {
        Owner::table('lendings')->where('id', Input::id())->delete();

        return $this->done('Removed.');
    }

    /* ---- simulator ---- */

    public function saveSimulator()
    {
        set_setting('family', (string) Input::num('family', 0));
        set_setting('personal', (string) Input::num('personal', 0));
        set_setting('negotiate', Input::has('negotiate') ? '1' : '0');
        set_setting('rate2', (string) Input::num('rate2', 0, 100));
        set_setting('neg_month', (string) (int) Input::num('neg_month', 1, 36));
        $sc = Input::raw('scenario') ?: 'base';
        set_setting('scenario', isset(config('site.scenarios')[$sc]) ? $sc : 'base');

        return $this->done('Simulator updated.');
    }
}
