<?php

namespace Tests\Feature\Site;

use App\Services\Site\Actuals;
use App\Services\Site\Loans;
use App\Services\Site\Simulator;
use App\Support\Site\SiteDb as DB;
use Illuminate\Database\QueryException;
use Tests\SiteTestCase;

/** Loans, actuals, the all-debts payment sheet, unpaid interest that adds up. */
class DebtsTest extends SiteTestCase
{
    private function twoLoans(): void
    {
        DB::insert("INSERT INTO loans(user_id, lender, principal, rate, opened, notes) VALUES (?, 'A', 10000, 3.5, '2027-01-01', ''), (?, 'B', 7000, 2, '2027-01-01', '')", [uid(), uid()]);
    }

    private function move(int $loan, string $d, string $kind, float $amount, float $interest = 0): void
    {
        DB::insert('INSERT INTO loan_moves(user_id, loan_id, d, kind, amount, interest) VALUES (?, ?, ?, ?, ?, ?)', [uid(), $loan, $d, $kind, $amount, $interest]);
    }

    public function test_loans_and_actuals(): void
    {
        $this->signIn();
        $this->assertSame(0.0, Loans::total(), 'no loans means zero debt');
        $this->twoLoans();
        $pd = Simulator::planDebt();
        $this->assertTrue($pd['debt'] == 17000.0 && abs($pd['rate'] - (10000 * 3.5 + 7000 * 2) / 17000) < 1e-9 && Simulator::params()['debt'] == 17000.0, 'model debt and rate come from the debt sheet');
        $this->assertEquals(17000.0, Loans::total('2027-01-31'), 'total debt is sum of principals');
        $this->move(1, '2027-01-20', 'payment', 600, 350);
        $this->assertEquals(16750.0, Loans::total('2027-01-31'), 'payment reduces only principal');
        $this->assertEquals(17000.0, Loans::total('2027-01-19'), 'payment not counted before its date');
        $this->move(2, '2027-01-25', 'charge', 100);
        $this->assertEquals(16850.0, Loans::total('2027-01-31'), 'charge adds to balance');
        $this->assertSame('A', Loans::withBalance('2027-01-31')[0]['lender'], 'highest rate listed first');
        $threw = false;
        try {
            $this->move(1, '2027-01-21', 'payment', 100, 200);
        } catch (QueryException) {
            $threw = true;
        }
        $this->assertTrue($threw, 'interest above payment is rejected');

        $e = fn (string $d, string $kind, string $cat, float $amount) => DB::insert('INSERT INTO entries(user_id, d, kind, category, amount) VALUES (?, ?, ?, ?, ?)', [uid(), $d, $kind, $cat, $amount]);
        $e('2027-01-05', 'income', 'Temporary job', 500);
        $e('2027-01-10', 'expense', 'Family', 350);
        $e('2027-02-03', 'income', 'Freelance', 200);
        $a = Actuals::month(1);
        $this->assertEquals(500.0, $a['income'], 'month income');
        $this->assertLessThan(1e-9, abs($a['net'] - (500 - 350 - 600)), 'month net = income − costs − loan payments');
        $e('2026-11-20', 'income', 'Freelance', 50);
        $this->assertEquals(550.0, Actuals::month(1)['income'], 'entries before the start count in month 1');
        $this->assertEquals(200.0, Actuals::month(2)['income'], 'next month separate');
    }

    public function test_debt_list_shows_totals_with_interest(): void
    {
        $this->signIn();
        $this->twoLoans(); // ৳10,000 at 3.5% and ৳7,000 at 2% a month
        $this->get(route('site.debts'))->assertOk()
            ->assertSeeInOrder(['Total owed', '৳17,000', 'Interest this month', '৳490', 'Total with interest', '৳17,490'])
            ->assertSee('With interest')->assertSee('৳10,350')->assertSee('৳7,140');

        DB::delete("DELETE FROM loans WHERE lender = 'B'");
        $this->get(route('site.debts'))->assertOk()->assertSeeInOrder(['Total', '৳10,000', '৳350', '৳10,350'], false);
    }

    public function test_entry_checks(): void
    {
        $this->signIn();
        $this->assertTrue($this->refused('money.entry.store', ['cat' => 'income|Hacked', 'd' => '2027-01-01', 'amount' => '5']), 'unknown category rejected');
        $this->assertTrue($this->refused('money.entry.store', ['cat' => 'income|SaaS', 'd' => '2026-02-30', 'amount' => '5']), 'invalid date rejected');
        $this->assertSame(['Income added.', 'ok'], $this->act('money.entry.store', ['cat' => 'income|SaaS', 'd' => '2027-01-01', 'amount' => '5', 'note' => ' trimmed ']));
        $this->assertSame('trimmed', $this->val("SELECT note FROM entries WHERE category = 'SaaS'"));
        $this->assertSame('Expense added.', $this->act('money.entry.store', ['cat' => 'expense|Health', 'd' => '2027-01-01', 'amount' => '7'])[0]);
    }

    public function test_debt_sheet(): void
    {
        $this->signIn();
        $this->twoLoans();
        $this->move(1, '2027-01-20', 'payment', 600, 350);
        $moves = fn () => (int) $this->val('SELECT COUNT(*) FROM loan_moves');
        $before = $moves();
        $msg = $this->act('debts.record.sheet', ['d' => '2027-02-10', 'note' => 'batch', 'paid_1' => '500', 'int_1' => '', 'paid_2' => '200', 'int_2' => '50', 'add_2' => '30']);
        $this->assertTrue($msg === ['3 records saved.', 'ok'] && $moves() === $before + 3, 'sheet saves several records at once');
        $bal1 = 10000 - 250; // loan A after the January payment's 250 principal
        $this->assertLessThan(1e-9, abs((float) $this->val("SELECT interest FROM loan_moves WHERE loan_id = 1 AND d = '2027-02-10'") - round($bal1 * 0.035, 2)), 'blank interest uses the month interest');
        $before = $moves();
        $this->assertTrue($this->refused('debts.record.sheet', ['d' => '2027-02-11', 'paid_1' => '100', 'paid_2' => '10', 'int_2' => '20']) && $moves() === $before, 'bad row rejects the whole sheet');
        $this->assertTrue($this->refused('debts.record.sheet', ['d' => '2027-02-11', 'paid_1' => '', 'paid_2' => '']), 'empty sheet is rejected');
        $this->assertTrue($this->refused('debts.record.sheet', ['d' => '2026-06-01', 'paid_1' => '100']), 'payment before the debt started is rejected');
        $s = Loans::sheet(1);
        $this->assertTrue(count($s['months']) === 12 && $s['months'][0] === 1, 'sheet has 12 months');
        $this->assertTrue($s['flow'][2][2]['paid'] == 200.0 && $s['flow'][2][2]['added'] == 30.0 && $s['flow'][1][1]['paid'] == 600.0, 'sheet flows by month');
        $this->assertFalse(isset($s['bal'][1][12]), 'future months have no balance');

        $this->assertSame('Payment recorded.', $this->act('debts.record.store', ['loan_id' => '1', 'kind' => 'payment', 'd' => '2027-03-01', 'amount' => '100', 'interest' => '20', 'note' => ''])[0]);
        $this->assertTrue($this->refused('debts.record.store', ['loan_id' => '1', 'kind' => 'payment', 'd' => '2027-03-01', 'amount' => '100', 'interest' => '200']), 'interest above the payment is refused with a message');
        $this->assertTrue($this->refused('debts.record.store', ['loan_id' => '999', 'kind' => 'payment', 'd' => '2027-03-01', 'amount' => '100', 'interest' => '0']), 'a payment to an unknown loan is refused');
        $this->assertSame('Loan added.', $this->act('debts.loan.store', ['lender' => 'C', 'principal' => '5000', 'rate' => '2', 'opened' => '2027-01-01', 'relationship' => '', 'notes' => ''])[0]);
        $this->assertSame('Loan and its history deleted.', $this->act('debts.loan.delete', ['id' => '1'])[0]);
        $this->assertSame(0, (int) $this->val('SELECT COUNT(*) FROM loan_moves WHERE loan_id = 1'));
    }

    public function test_unpaid_interest_adds_up(): void
    {
        $this->signIn();
        DB::insert("INSERT INTO loans(user_id, lender, principal, rate, opened, compounds, notes) VALUES (?, 'C', 10000, 5, '2026-01-01', 1, ''), (?, 'D', 10000, 5, '2026-01-01', 0, '')", [uid(), uid()]);
        $c = (int) $this->val("SELECT id FROM loans WHERE lender = 'C'");
        $autos = fn () => DB::select('SELECT d, amount FROM loan_moves WHERE loan_id = ? AND auto = 1 ORDER BY d', [$c]);
        $this->move($c, '2026-02-10', 'payment', 300, 300);
        $this->assertSame(3, Loans::applyInterest(null, null, '2026-03-31'), 'three months charged');
        $a = $autos();
        $this->assertTrue(count($a) === 3 && $a[0]['amount'] == 500.0 && $a[1]['amount'] == 225.0 && $a[2]['amount'] == 536.25 && $a[2]['d'] === '2026-03-31', 'unpaid interest compounds month by month');
        $this->assertLessThan(1e-9, abs(Loans::balance($c, '2026-03-31') - 11261.25), 'balance includes added interest');
        $this->assertSame(0, (int) $this->val("SELECT COUNT(*) FROM loan_moves m JOIN loans l ON l.id = m.loan_id WHERE l.lender = 'D'"), 'loans without the option are untouched');
        $this->assertTrue(Loans::applyInterest(null, null, '2026-03-31') === 0 && count($autos()) === 3, 'running again adds nothing');
        $this->move($c, '2026-02-20', 'payment', 225, 225);
        Loans::applyInterest($c, '2026-02-20', '2026-03-31');
        $a = $autos();
        $this->assertTrue(count($a) === 2 && $a[1]['d'] === '2026-03-31' && $a[1]['amount'] == 525.0, 'late payment recalculates that month and later');
        $this->assertTrue($this->refused('debts.record.delete', ['id' => (string) $this->val('SELECT id FROM loan_moves WHERE loan_id = ? AND auto = 1 LIMIT 1', [$c])]), 'automatic interest cannot be deleted by hand');
        $this->act('debts.loan.update', ['id' => (string) $c, 'lender' => 'C', 'rate' => '5', 'relationship' => '', 'notes' => '']);
        $this->assertCount(0, $autos(), 'turning the option off removes automatic interest');
    }
}
