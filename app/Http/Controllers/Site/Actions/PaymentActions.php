<?php

namespace App\Http\Controllers\Site\Actions;

use App\Exceptions\Site\UserError;
use App\Http\Controllers\Site\SiteController;
use App\Services\Site\Mailer;
use App\Services\Site\Payments;
use App\Support\Site\Input;
use App\Support\Site\Owner;
use App\Support\Site\SiteDb as DB;
use RuntimeException;

/** Payment dates and email reminders. */
class PaymentActions extends SiteController
{
    public function add()
    {
        $repeat = Input::raw('repeat_kind') ?: 'once';
        if (! isset(config('site.pay_repeats')[$repeat])) {
            throw new UserError('Choose how often it repeats.');
        }
        $loanId = (int) Input::raw('loan_id');
        if ($loanId && ! Owner::owns('loans', $loanId)) {
            $loanId = 0;
        }
        Owner::insert('payments', ['title' => Input::str('title', 100, true), 'amount' => Input::num('amount', 0.01, null, false),
            'due' => Input::date('due'), 'repeat_kind' => $repeat, 'remind_days' => (int) Input::num('remind_days', 0, 60),
            'loan_id' => $loanId ?: null, 'note' => Input::str('note', 200)]);

        return $this->done('Payment date added.');
    }

    public function delete()
    {
        Owner::table('payments')->where('id', Input::id())->delete();

        return $this->done('Payment date removed.');
    }

    public function paid()
    {
        $id = Input::own('payments');
        $due = Input::date('due');
        if (Input::has('undo')) {
            DB::delete('DELETE FROM payment_done WHERE user_id = ? AND payment_id = ? AND due = ?', [uid(), $id, $due]);

            return $this->done('Marked as not paid.');
        }
        DB::insert('INSERT IGNORE INTO payment_done(user_id, payment_id, due, paid_at) VALUES (?, ?, ?, NOW())', [uid(), $id, $due]);
        $forDebt = Owner::table('payments')->where('id', $id)->whereNotNull('loan_id')->exists();

        return $this->done('Marked as paid.'.($forDebt ? ' Record the amount on the Debts page too, so the balance goes down.' : ''));
    }

    /** Your reminder choices: on or off, and the address. The mail server itself is set in .env. */
    public function saveEmail()
    {
        $to = Input::str('remind_to', 190);
        if ($to !== '' && ! filter_var($to, FILTER_VALIDATE_EMAIL)) {
            throw new UserError("Not a valid email address: $to");
        }
        $on = Input::has('reminders_on');
        set_setting('reminders_on', $on ? '1' : '0');
        set_setting('remind_to', $to); // blank = your account's email
        set_setting('reminders_retry_at', '0');

        return $this->done($on ? 'Saved. Reminders go to '.Mailer::config()['to'].'.' : 'Saved. You won’t get reminder emails.');
    }

    public function testEmail()
    {
        $days = config('site.remind_days_default');
        $to = Mailer::config()['to'];
        try {
            Mailer::send($to, 'Steady Ground test email', "Email reminders work.\n\nYou'll get one email when a payment is $days days away (or whatever you set for that payment).\n\n— Steady Ground\n");
        } catch (RuntimeException $e) {
            throw new UserError($e->getMessage());
        }

        return $this->done("Test email sent to $to. Check the inbox (and spam folder).");
    }

    public function runReminders()
    {
        try {
            $n = Payments::sendDueReminders();
        } catch (RuntimeException $e) {
            throw new UserError($e->getMessage());
        }
        set_setting('reminders_error', '');

        return $this->done($n ? "Reminder sent for $n payment".($n === 1 ? '' : 's').'.' : 'Nothing is due for a reminder right now.');
    }
}
