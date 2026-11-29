<?php

namespace Tests\Feature\Site;

use App\Services\Site\Setup;
use App\Support\Site\SiteDb as DB;
use Tests\SiteTestCase;

/** The Get started checklist on Home, the + Add menu and the phone tab bar. */
class SetupTest extends SiteTestCase
{
    public function test_get_started_checklist(): void
    {
        $this->signIn('paris.bala@example.com', 'Paris Bala');
        $home = $this->get(route('site.home'))->assertOk();
        $home->assertSee('Get started')->assertSee('0/5')->assertDontSee('Good morning')->assertDontSee('Good evening')
            ->assertSee(route('site.money').'#m-account', false)->assertSee(route('site.debts').'#m-debt', false);
        $this->assertSame(0, Setup::checklist()['done']);

        $this->act('money.account.store', ['name' => 'Cash', 'kind' => 'cash', 'amount' => '100', 'd' => today_ymd()]);
        $this->act('money.income.store', ['kind' => 'fixed', 'source' => 'Job', 'category' => '', 'amount' => '1000', 'from_month' => '2027-01', 'to_month' => '', 'note' => '']);
        $this->assertSame('Noted: no debts. You can still add one any time on Debts.', $this->act('home.setup.update', ['step' => 'no_debts'])[0]);
        $this->assertSame(3, Setup::checklist()['done'], 'accounts, income and "no debts" count as done');
        $this->act('settings.plan.update', ['start' => '2027-01', 'buffer_share' => '20', 'allowance_share' => '10', 'allowance_threshold' => '1000', 'usd_rate' => '122']);
        $this->assertSame(4, Setup::checklist()['done'], 'saving settings confirms the start month');
        $this->get(route('site.home'))->assertSee('4/5');

        $this->act('home.setup.update', []);
        $this->assertNull(Setup::checklist(), 'the checklist can be hidden');
        $this->get(route('site.home'))->assertOk()->assertDontSee('Get started');
    }

    public function test_checklist_goes_away_when_everything_is_done(): void
    {
        $this->signIn();
        set_setting('start_confirmed', '1');
        foreach ([
            "INSERT INTO accounts(user_id, name) VALUES (?, 'Cash')",
            "INSERT INTO loans(user_id, lender, principal, rate, opened, notes) VALUES (?, 'A', 1, 1, '2027-01-01', '')",
            "INSERT INTO income_plan(user_id, kind, source, amount, from_month) VALUES (?, 'fixed', 'Job', 1, '2027-01')",
            "INSERT INTO payments(user_id, title, due) VALUES (?, 'Rent', '2027-01-05')",
        ] as $sql) {
            DB::insert($sql, [uid()]);
        }
        $this->assertNull(Setup::checklist(), 'without site email there are 5 steps, all done');

        // With the site's mail server set in .env there is an email step: done while reminders are on.
        config(['mail.default' => 'smtp', 'mail.from.address' => 'app@example.com', 'mail.mailers.smtp.host' => 'smtp.example.com']);
        $this->assertNull(Setup::checklist(), 'reminders are on by default');
        set_setting('reminders_on', '0');
        $this->assertSame([5, 6], [Setup::checklist()['done'], Setup::checklist()['total']], 'turned off, the email step is open again');
    }

    public function test_add_menu_and_tab_bar(): void
    {
        $this->signIn();
        $this->samplePlan(); // so Goals has a study log form
        $page = $this->get(route('site.goals'))->assertOk();
        $page->assertSee('+ Add')->assertSee(route('site.money').'#m-entry', false)->assertSee(route('site.goals').'#m-job', false)
            ->assertSee('class="tabbar"', false)->assertSee('Skip to content');
        $this->get(route('site.home'))->assertOk()->assertSee('data-tabs', false)
            ->assertSeeInOrder(['Needs attention', 'This month’s tasks', 'Recent money', 'How it’s going', 'Over time'], false);
        foreach (['home', 'money', 'debts', 'goals', 'settings'] as $p) {
            $this->get(route('site.'.$p))->assertOk()->assertSee('class="page-cols"', false)->assertSee('class="page-side"', false)->assertSee('data-tabs', false);
        }
        foreach (['m-entry' => 'money', 'm-payment' => 'money', 'm-account' => 'money', 'm-income' => 'money', 'm-debt' => 'debts', 'm-lend' => 'debts', 'm-job' => 'goals', 'm-study' => 'goals'] as $form => $on) {
            $this->get(route('site.'.$on))->assertSee('id="'.$form.'"', false);
        }
    }
}
