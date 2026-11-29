<?php

namespace Tests\Feature\Site;

use App\Models\User;
use App\Services\Site\Accounts;
use App\Services\Site\Loans;
use App\Services\Site\Settings;
use App\Support\Site\SiteDb as DB;
use Tests\SiteTestCase;

/** Every account has its own plan: nobody can see, change or point at someone else's records. */
class IsolationTest extends SiteTestCase
{
    private function as(User $u): void
    {
        $this->actingAs($u, 'web');
        Settings::flush();
    }

    public function test_accounts_only_see_and_change_their_own_data(): void
    {
        // Alice fills in a plan.
        $alice = $this->signIn('alice@example.com', 'Alice');
        $this->samplePlan();
        DB::insert("INSERT INTO loans(user_id, lender, principal, rate, opened, notes) VALUES (?, 'Alice Lender', 90000, 3, '2027-01-01', '')", [uid()]);
        $this->act('money.account.store', ['name' => 'Alice Bank', 'kind' => 'bank', 'amount' => '5000', 'd' => '2027-01-01']);
        $this->act('money.entry.store', ['d' => today_ymd(), 'cat' => 'income|Freelance', 'amount' => '777', 'note' => 'Alice invoice', 'account_id' => '1']);
        $this->act('money.payment.store', ['title' => 'Alice rent', 'amount' => '100', 'due' => today_ymd(), 'repeat_kind' => 'once', 'remind_days' => '3', 'note' => '']);
        $this->act('goals.job.store', ['d' => today_ymd(), 'company' => 'Alice Corp', 'role' => '', 'channel' => '', 'status' => 'applied', 'rate' => '', 'next_step' => '']);
        set_setting('family', '12345');
        $aLoan = (int) $this->val("SELECT id FROM loans WHERE lender = 'Alice Lender'");
        $aAcct = (int) $this->val("SELECT id FROM accounts WHERE name = 'Alice Bank'");
        $aEntry = (int) $this->val("SELECT id FROM entries WHERE note = 'Alice invoice'");
        $aPay = (int) $this->val("SELECT id FROM payments WHERE title = 'Alice rent'");
        $aJob = (int) $this->val("SELECT id FROM job_applications WHERE company = 'Alice Corp'");
        $aLang = (int) $this->val('SELECT id FROM languages WHERE user_id = ?', [$alice->id]);
        $aTask = (int) $this->val('SELECT MIN(id) FROM tasks WHERE user_id = ?', [$alice->id]);

        // Bob signs up and sees a fresh plan.
        $bob = $this->signIn('bob@example.com', 'Bob');
        $this->assertNotSame('12345', setting('family'), 'settings are per account');
        $this->assertSame(0.0, Loans::total('2099-01-01'), 'Bob owes nothing');
        $this->assertSame([], Accounts::withBalance(), 'Bob has no accounts');
        foreach (['site.home', 'site.money', 'site.debts', 'site.goals'] as $page) {
            $this->get(route($page))->assertOk()->assertDontSee('Alice');
        }
        $this->get(route('site.money', ['a' => $aAcct]))->assertOk()->assertDontSee('Alice Bank');
        $this->assertStringNotContainsString('Alice', $this->get(route('site.backup'))->streamedContent(), 'Bob’s download has none of Alice’s rows');
        $this->assertStringNotContainsString('Alice', $this->get(route('site.export', 'entries'))->streamedContent());

        // Bob can't change or use Alice's records, even by guessing ids.
        $this->act('debts.loan.delete', ['id' => (string) $aLoan]);
        $this->act('money.entry.delete', ['id' => (string) $aEntry]);
        $this->act('money.account.delete', ['id' => (string) $aAcct]);
        $this->act('money.payment.delete', ['id' => (string) $aPay]);
        $this->act('goals.job.delete', ['id' => (string) $aJob]);
        $this->act('goals.language.delete', ['id' => (string) $aLang]);
        $this->act('plan.task.toggle', ['id' => (string) $aTask, 'done' => '1']);
        $this->act('plan.task.update', ['id' => (string) $aTask, 'text' => 'hacked']);
        $this->assertTrue($this->refused('debts.loan.update', ['id' => (string) $aLoan, 'lender' => 'hacked', 'rate' => '1', 'relationship' => '', 'notes' => '']));
        $this->assertTrue($this->refused('debts.record.store', ['loan_id' => (string) $aLoan, 'kind' => 'payment', 'd' => today_ymd(), 'amount' => '1', 'interest' => '0']), 'no payments to Alice’s loan');
        $this->assertTrue($this->refused('money.entry.store', ['d' => today_ymd(), 'cat' => 'income|Freelance', 'amount' => '1', 'account_id' => (string) $aAcct]), 'no entries into Alice’s account');
        $this->assertTrue($this->refused('money.account.balance', ['id' => (string) $aAcct, 'd' => today_ymd(), 'amount' => '1']), 'no balance for Alice’s account');
        $this->assertTrue($this->refused('goals.study.store', ['lang_id' => (string) $aLang, 'd' => today_ymd(), 'minutes' => '5']), 'no study log on Alice’s language');
        $this->assertTrue($this->refused('money.payment.paid', ['id' => (string) $aPay, 'due' => today_ymd()]), 'can’t tick Alice’s payment');
        $this->act('money.payment.store', ['title' => 'Bob fee', 'amount' => '', 'due' => today_ymd(), 'repeat_kind' => 'once', 'remind_days' => '3', 'note' => '', 'loan_id' => (string) $aLoan]);
        $this->assertNull($this->val("SELECT loan_id FROM payments WHERE title = 'Bob fee'"), 'Bob’s payment can’t point at Alice’s loan');

        // Alice's plan is untouched.
        $this->as($alice);
        $this->assertSame(1, (int) $this->val('SELECT COUNT(*) FROM loans WHERE id = ? AND lender = ?', [$aLoan, 'Alice Lender']));
        $this->assertSame(1, (int) $this->val('SELECT COUNT(*) FROM entries WHERE id = ?', [$aEntry]));
        $this->assertSame(1, (int) $this->val('SELECT COUNT(*) FROM accounts WHERE id = ?', [$aAcct]));
        $this->assertSame(1, (int) $this->val('SELECT COUNT(*) FROM payments WHERE id = ?', [$aPay]));
        $this->assertSame(1, (int) $this->val('SELECT COUNT(*) FROM job_applications WHERE id = ?', [$aJob]));
        $this->assertSame(1, (int) $this->val('SELECT COUNT(*) FROM languages WHERE id = ?', [$aLang]));
        $this->assertSame(0, (int) $this->val('SELECT done FROM tasks WHERE id = ?', [$aTask]));
        $this->assertNotSame('hacked', $this->val('SELECT text FROM tasks WHERE id = ?', [$aTask]));
        $this->assertSame(0, (int) $this->val('SELECT COUNT(*) FROM payment_done'));
        $this->assertSame('12345', setting('family'));
        $this->get(route('site.money'))->assertOk()->assertSee('Alice Bank')->assertDontSee('Bob fee');

        // Deleting an account removes its plan with it.
        $bob->delete();
        $this->assertSame(0, (int) $this->val('SELECT COUNT(*) FROM tasks WHERE user_id = ?', [$bob->id]));
        $this->assertSame(0, (int) $this->val('SELECT COUNT(*) FROM payments WHERE user_id = ?', [$bob->id]));
        $this->assertGreaterThan(0, (int) $this->val('SELECT COUNT(*) FROM tasks WHERE user_id = ?', [$alice->id]));
    }
}
