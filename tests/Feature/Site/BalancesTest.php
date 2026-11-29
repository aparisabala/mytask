<?php

namespace Tests\Feature\Site;

use App\Services\Site\Accounts;
use App\Services\Site\IncomePlan;
use App\Services\Site\Lending;
use App\Services\Site\Simulator;
use App\Support\Site\SiteDb as DB;
use Tests\SiteTestCase;

/** Accounts and balances, transfers, and money lent to others. */
class BalancesTest extends SiteTestCase
{
    public function test_balances(): void
    {
        $this->signIn();
        DB::insert("INSERT INTO loans(user_id, lender, principal, rate, opened, notes) VALUES (?, 'A', 10000, 3.5, '2027-01-01', '')", [uid()]);
        $this->act('money.account.store', ['name' => 'BRAC Bank', 'kind' => 'bank', 'amount' => '50000', 'd' => '2027-01-01']);
        $this->act('money.account.store', ['name' => 'bKash', 'kind' => 'mobile', 'amount' => '', 'd' => '2027-01-01']);
        $brac = (int) $this->val("SELECT id FROM accounts WHERE name = 'BRAC Bank'");
        $bk = (int) $this->val("SELECT id FROM accounts WHERE name = 'bKash'");
        $bal = fn (string $d) => array_column(Accounts::withBalance($d), 'balance', 'name');
        $this->assertSame(['BRAC Bank' => 50000.0, 'bKash' => 0.0], $bal('2027-01-01'), 'starting balance, and none means zero');
        $this->act('money.entry.store', ['d' => '2027-01-05', 'cat' => 'income|Freelance', 'amount' => '20000', 'note' => '', 'account_id' => (string) $bk]);
        $this->act('money.entry.store', ['d' => '2027-01-06', 'cat' => 'expense|Family', 'amount' => '3000', 'note' => '', 'account_id' => (string) $bk]);
        $this->act('money.entry.store', ['d' => '2027-01-06', 'cat' => 'expense|Family', 'amount' => '999', 'note' => '', 'account_id' => '']);
        $this->act('money.transfer.store', ['d' => '2027-01-07', 'from_id' => (string) $bk, 'to_id' => (string) $brac, 'amount' => '10000', 'note' => '']);
        $this->act('debts.record.sheet', ['d' => '2027-01-08', 'note' => '', 'account_id' => (string) $brac, 'paid_1' => '5000', 'int_1' => '1000']);
        $b = $bal('2027-01-31');
        $this->assertTrue($b['bKash'] == 7000.0 && $b['BRAC Bank'] == 55000.0, 'income, costs, transfers and debt payments move balances: '.json_encode($b));
        $this->assertEquals(62000.0, Accounts::total('2027-01-31'), 'entries without an account change nothing');
        $this->assertEquals(20000.0, $bal('2027-01-05')['bKash'], 'balances on an earlier date');
        $this->act('money.entry.store', ['d' => '2027-01-10', 'cat' => 'expense|Personal', 'amount' => '50', 'note' => '', 'account_id' => (string) $bk]);
        $this->act('money.account.balance', ['id' => (string) $bk, 'd' => '2027-01-10', 'amount' => '6500', 'note' => '']);
        $this->act('money.entry.store', ['d' => '2027-01-10', 'cat' => 'expense|Personal', 'amount' => '100', 'note' => '', 'account_id' => (string) $bk]);
        $this->act('money.entry.store', ['d' => '2027-01-11', 'cat' => 'expense|Personal', 'amount' => '500', 'note' => '', 'account_id' => (string) $bk]);
        $this->assertEquals(5900.0, $bal('2027-01-31')['bKash'], 'setting a balance resets it; what was added before it is inside it, what is added after counts, even the same day');
        $this->assertTrue($this->refused('money.transfer.store', ['d' => '2027-01-12', 'from_id' => (string) $bk, 'to_id' => (string) $bk, 'amount' => '1', 'note' => '']), 'transfer to the same account is rejected');
        $this->assertTrue($this->refused('money.entry.store', ['d' => '2027-01-12', 'cat' => 'income|Freelance', 'amount' => '1', 'note' => '', 'account_id' => '99999']), 'unknown account is rejected');
        $this->assertCount(7, Accounts::activity($bk), 'activity lists every movement');
        $this->act('money.account.update', ['id' => (string) $bk, 'name' => 'bKash wallet', 'kind' => 'weird']);
        $this->assertSame('other', $this->val('SELECT kind FROM accounts WHERE id = ?', [$bk]), 'unknown account type becomes "other"');
        $this->act('money.account.delete', ['id' => (string) $bk]);
        $this->assertTrue((int) $this->val('SELECT COUNT(*) FROM entries WHERE amount IN (20000, 3000)') === 2 && $this->val('SELECT account_id FROM entries WHERE amount = 20000') === null, 'removing an account keeps its entries');
    }

    public function test_borrowed_money_goes_into_an_account(): void
    {
        $this->signIn();
        $this->act('money.account.store', ['name' => 'Cash', 'kind' => 'cash', 'amount' => '1000', 'd' => '2027-01-01']);
        $cash = (int) $this->val("SELECT id FROM accounts WHERE name = 'Cash'");
        $loan = fn (string $lender, string $acct) => $this->act('debts.loan.store', ['lender' => $lender, 'principal' => '50000', 'rate' => '3', 'opened' => '2027-01-05', 'relationship' => '', 'notes' => '', 'account_id' => $acct]);
        $this->assertSame('Loan added, and the money is in Cash.', $loan('Uncle', (string) $cash)[0]);
        $this->assertSame('Loan added.', $loan('Old debt', '')[0], 'an older debt goes into no account');
        $bal = fn (string $d) => array_column(Accounts::withBalance($d), 'balance', 'name')['Cash'];
        $this->assertEquals(51000.0, $bal('2027-01-31'), 'borrowed money is added to the account it went into');
        $this->assertEquals(1000.0, $bal('2027-01-04'), 'not before the day it was borrowed');
        $this->assertSame('borrow', Accounts::activity($cash)[0]['what'], 'it shows in the account’s activity');
        $this->get(route('site.money', ['a' => $cash]))->assertOk()->assertSee('Borrowed from Uncle');
        $this->get(route('site.debts'))->assertOk()->assertSee('Where did the borrowed money go?');

        $uncle = (string) $this->val("SELECT id FROM loans WHERE lender = 'Uncle'");
        $this->act('debts.loan.update', ['id' => $uncle, 'lender' => 'Uncle', 'rate' => '3', 'relationship' => '', 'notes' => '', 'account_id' => '']);
        $this->assertEquals(1000.0, $bal('2027-01-31'), 'changing it to no account takes it off the balance');

        // A new account and money borrowed into it on the same day: the borrowed money is added.
        $this->act('money.account.store', ['name' => 'Cash in hand', 'kind' => 'cash', 'amount' => '20000', 'd' => today_ymd()]);
        $hand = (int) $this->val("SELECT id FROM accounts WHERE name = 'Cash in hand'");
        $this->act('debts.loan.store', ['lender' => 'Billo', 'principal' => '20000', 'rate' => '0', 'opened' => today_ymd(), 'relationship' => '', 'notes' => '', 'account_id' => (string) $hand]);
        $this->assertEquals(40000.0, array_column(Accounts::withBalance(), 'balance', 'name')['Cash in hand'], 'same-day borrowing counts when added after the balance');

        $other = $this->signIn('other@example.com');
        $this->assertTrue($this->refused('debts.loan.store', ['lender' => 'X', 'principal' => '1', 'rate' => '1', 'opened' => '2027-01-05', 'account_id' => (string) $cash]), 'can’t put money in someone else’s account');
        $this->assertSame(0, (int) $this->val('SELECT COUNT(*) FROM loans WHERE user_id = ?', [$other->id]));
    }

    public function test_money_you_lent(): void
    {
        $this->signIn();
        $this->assertTrue(Lending::monthsBetween('2027-01-10', '2027-04-10') == 3.0 && Lending::monthsBetween('2027-01-10', '2027-01-25') == 0.5 && Lending::monthsBetween('2027-03-01', '2027-01-01') == 0.0, 'months between dates');
        $this->act('debts.lent.store', ['borrower' => 'Karim', 'amount' => '100000', 'rate' => '2', 'lent_on' => '2027-01-10', 'due' => '2027-07-10', 'note' => '', 'account_id' => '']);
        $k = Lending::all(true)[0];
        $this->assertEquals(112000.0, $k['expected'], 'simple interest to the return date');
        $this->assertTrue(Lending::returnsByMonth()[7] == 112000.0 && IncomePlan::baseIncomes()['future'][6] == 112000.0 && IncomePlan::baseIncomes()['sure'][6] == 0.0, 'expected return counts as uncertain income in its month');
        $debtFree = function () {
            $p = array_merge(Simulator::params(), ['debt' => 300000.0, 'rate' => 3.0, 'family' => 0.0, 'personal' => 0.0]);
            $base = IncomePlan::baseIncomes();
            $base['sure'] = array_fill(0, 36, 20000.0);

            return Simulator::summarize($p, Simulator::simulate($p, $base, 'base', Simulator::rules()))['free'];
        };
        $with = $debtFree();
        $this->act('debts.lent.due', ['id' => (string) $k['id'], 'due' => '2028-07-10']);
        $this->assertTrue($debtFree() > $with && Lending::returnsByMonth()[19] > 112000.0, 'a later return date moves the debt-free date later');
        $this->assertTrue($this->refused('debts.lent.due', ['id' => (string) $k['id'], 'due' => '2026-01-01']), 'return date before lending is rejected');
        $this->act('debts.lent.returned', ['id' => (string) $k['id'], 'd' => '2027-08-01', 'amount' => '110000', 'account_id' => '']);
        $this->assertTrue(Lending::all(true) === [] && array_sum(Lending::returnsByMonth()) == 0.0
            && (float) $this->val("SELECT amount FROM entries WHERE category = 'Money returned to me'") == 110000.0, 'returned: off the plan, into income');
        $this->assertTrue($this->refused('debts.lent.returned', ['id' => (string) $k['id'], 'd' => '2027-08-02', 'amount' => '1', 'account_id' => '']), 'can’t mark returned twice');
    }
}
