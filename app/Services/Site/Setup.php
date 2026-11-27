<?php

namespace App\Services\Site;

use App\Support\Site\Owner;

/** The "Get started" checklist on Home: the few things that make the plan useful, and whether each is done. */
class Setup
{
    /** Each step: [key, title, why, done, button label, link]. Links ending in #m-… open that form. */
    public static function steps(): array
    {
        $has = fn (string $t) => Owner::table($t)->exists();

        return array_values(array_filter([
            ['start', 'Choose when your plan starts', 'Your 36 months count from this month. It is set to the month you signed up.',
                setting('start_confirmed') === '1', 'Check the start month', route('site.settings').'#plan'],
            ['accounts', 'Add where you keep money', 'Bank, bKash, cash… with what each holds today, so you always see what you have.',
                $has('accounts'), 'Add an account', route('site.money').'#m-account'],
            ['debts', 'Add what you owe', 'Each debt with today’s amount and monthly interest. This gives you a debt-free date.',
                $has('loans') || setting('no_debts') === '1', 'Add a debt', route('site.debts').'#m-debt'],
            ['income', 'Add the income you expect', 'Salary, freelance, anything coming in. Your monthly targets come from this.',
                $has('income_plan'), 'Plan income', route('site.money').'#m-income'],
            ['payments', 'Add dates you must pay', 'Instalments, rent, bills. You’ll see what’s due and never miss one.',
                $has('payments'), 'Add a payment date', route('site.money').'#m-payment'],
            // only when the site can send email (.env); reminders are then on unless you turned them off
            Mailer::siteReady() ? ['email', 'Get reminders by email (optional)', 'An email a few days before each payment is due.',
                Mailer::ready(), 'Turn on reminders', route('site.settings').'#email'] : null,
        ]));
    }

    /** The checklist to show, or null when it's finished or hidden. */
    public static function checklist(): ?array
    {
        if (setting('setup_hidden') === '1') {
            return null;
        }
        $steps = self::steps();
        $done = count(array_filter($steps, fn ($s) => $s[3]));
        if ($done === count($steps)) {
            return null;
        }

        return ['steps' => $steps, 'done' => $done, 'total' => count($steps)];
    }
}
