<?php

namespace Tests\Feature\Site;

use App\Services\Site\IncomePlan;
use App\Services\Site\Install;
use App\Services\Site\Simulator;
use App\Services\Site\Users;
use App\Support\Site\Owner;
use App\Support\Site\SiteDb as DB;
use Tests\SiteTestCase;

/** Seed, taka formatting, the debt model, the income plan, the plan calendar. */
class PlanModelTest extends SiteTestCase
{
    public function test_seed(): void
    {
        $this->assertSame(36, (int) $this->val('SELECT COUNT(*) FROM months'), '36 months in the shared template');
        $this->assertSame(36, (int) $this->val('SELECT SUM(to_m - from_m + 1) FROM phases'), '5 phases cover months 1–36');

        $u = Users::create('New', 'new@example.com', 'long enough pw');
        Owner::as((int) $u->id, function () {
            foreach (['tasks', 'languages', 'lang_tasks', 'entries', 'loans', 'accounts', 'income_plan', 'payments', 'job_applications', 'reviews'] as $t) {
                $this->assertSame(0, (int) $this->val("SELECT COUNT(*) FROM `$t` WHERE user_id = ?", [uid()]), "a new account starts with no $t");
            }
            $this->assertSame(['0', '0'], [setting('family'), setting('personal')], 'and no one else’s costs');
            $this->assertTrue(setting('start') === date('Y-m') && setting('sim_debt') === null && setting('rate') === null, 'a new plan starts this month');
        });
        Install::seedUser((int) $u->id);
        $this->assertSame(12, (int) $this->val('SELECT COUNT(*) FROM settings WHERE user_id = ?', [$u->id]), 'seeding twice adds nothing');
        $this->assertSame(36, (int) $this->val('SELECT COUNT(*) FROM months'), 'and leaves the template alone');
    }

    public function test_taka(): void
    {
        $this->signIn();
        $rate = config('site.usd_rate_default');
        $this->assertTrue(setting('currency') === 'BDT' && (float) setting('allowance_threshold') == 1000 * $rate && (float) setting('family') == 0.0, 'settings are in taka; your costs start at zero');
        $this->assertSame('৳12,34,567', money(1234567.0));
        $this->assertSame('৳999', money(999.0));
        $this->assertSame('−৳45,000', money(-45000.0));
        $this->assertSame('+৳5', money(5.0, true));
        $this->assertTrue(money_short(250000) === '৳2.5L' && money_short(12000000) === '৳1.2Cr' && money_short(25000) === '৳25k', 'chart labels');
        $b = IncomePlan::baseIncomes();
        $this->assertTrue(array_sum($b['sure']) + array_sum($b['future']) == 0 && IncomePlan::planned(1) == 0.0, 'no income planned means every target is zero');
        $this->assertSame('Save ~৳52,500 and reach ৳6,10,000.', fx('Save ~$430 and reach $5,000.'), 'plan text converted');
        $this->assertSame('about ৳14,64,000', fx('about $12k'));
        set_setting('usd_rate', '100');
        $this->assertSame('৳5,00,000', fx('$5,000'), 'changing the rate updates plan text');
    }

    public function test_simulator(): void
    {
        $this->signIn();
        // the original plan's living costs, so the model's numbers stay comparable with the JS version
        set_setting('family', (string) (350 * config('site.usd_rate_default')));
        set_setting('personal', (string) (80 * config('site.usd_rate_default')));
        set_setting('negotiate', '1');
        $this->assertTrue(Simulator::params()['debt'] == 0.0 && Simulator::run('base')[1]['total_int'] == 0, 'no debts means the model starts at zero');

        // The original plan's income curve, as fixed income, so the model's numbers stay comparable with the JS version.
        $legacy = array_map(fn ($x) => usd((float) $x['base_income']), Install::seedData()['months']);
        $p = array_merge(Simulator::params(), ['debt' => 17000 * config('site.usd_rate_default'), 'rate' => 3.5]);
        $base = ['sure' => $legacy, 'future' => array_fill(0, 36, 0.0)];
        $rules = Simulator::rules();
        $run = fn (string $sc, array $o = []) => Simulator::simulate(array_merge($p, $o), $base, $sc, $rules);
        $sum = fn (string $sc, array $o = []) => Simulator::summarize(array_merge($p, $o), $run($sc, $o));

        $this->assertGreaterThan($p['debt'], $run('base')['rows'][1]['debt'], 'debt grows in month 1');
        $b = $sum('base');
        $this->assertSame(19, $b['free'], 'base matches the JS model (debt-free in month 19)');
        $this->assertTrue(($sum('strong')['free'] ?? 99) <= $b['free'] && $b['free'] <= ($sum('cons')['free'] ?? 99), 'strong <= base <= slow');
        $this->assertEquals($sum('base', ['neg' => false, 'rate' => 1.0])['interest'], $sum('base', ['neg' => true, 'rate' => 1.0])['interest'], 'a negotiated rate never raises interest');
        $this->assertLessThan($sum('base', ['neg' => false])['interest'], $sum('base', ['neg' => true])['interest'], 'negotiation lowers total interest');
        $rows = $run('base')['rows'];
        $i = $b['free'];
        $this->assertLessThan(1e-6, abs($rows[$i]['toDebt'] - ($rows[$i - 1]['debt'] + $rows[$i]['interest'])), 'payoff month pays exactly balance + interest');
        $this->assertEquals(0, $run('base', ['debt' => 0])['total_int'], 'zero debt means zero interest');

        $fut = ['sure' => array_fill(0, 36, 10000.0), 'future' => array_merge(array_fill(0, 5, 0.0), array_fill(0, 31, 50000.0))];
        $this->assertTrue(Simulator::incomeFor($fut, 'base', 6) == 60000.0 && Simulator::incomeFor($fut, 'strong', 6) == 70000.0
            && Simulator::incomeFor($fut, 'cons', 6) == 10000.0 && Simulator::incomeFor($fut, 'cons', 8) == 47500.0
            && Simulator::incomeFor($fut, 'cons', 3) == 10000.0, 'scenarios move future income only');
    }

    public function test_income_plan(): void
    {
        $this->signIn();
        $add = fn (array $f) => $this->act('money.income.store', $f + ['category' => 'Freelance', 'note' => '', 'to_month' => '']);
        $add(['kind' => 'fixed', 'source' => 'Job', 'amount' => '40000', 'from_month' => '2027-01', 'to_month' => '2027-06']);
        $add(['kind' => 'fixed', 'source' => 'Better job', 'amount' => '60000', 'from_month' => '2027-07']);
        $add(['kind' => 'extra', 'source' => 'Bonus', 'amount' => '25000', 'from_month' => '2027-03', 'to_month' => '2027-12']);
        $add(['kind' => 'future', 'source' => 'Contract', 'amount' => '30000', 'from_month' => '2027-10']);
        $add(['kind' => 'fixed', 'source' => 'Old gig', 'amount' => '5000', 'from_month' => '2026-10', 'to_month' => '2027-02']);
        $im = IncomePlan::months();
        $this->assertTrue($im[1]['fixed'] == 45000.0 && $im[3]['fixed'] == 40000.0 && $im[6]['fixed'] == 40000.0 && $im[7]['fixed'] == 60000.0 && $im[36]['fixed'] == 60000.0, 'fixed income runs from..until');
        $this->assertTrue($im[3]['extra'] == 25000.0 && $im[4]['extra'] == 0.0, 'extra income lands in one month only');
        $this->assertTrue($im[9]['future'] == 0.0 && $im[10]['future'] == 30000.0 && $im[10]['total'] == 90000.0 && IncomePlan::planned(10) == 90000.0, 'future income starts later and is counted');
        $this->assertTrue(IncomePlan::baseIncomes()['sure'][2] == 65000.0 && IncomePlan::baseIncomes()['future'][9] == 30000.0, 'model splits sure and future');
        $this->assertTrue($this->refused('money.income.store', ['kind' => 'fixed', 'source' => 'X', 'amount' => '1', 'from_month' => '2027-05', 'to_month' => '2027-01']), 'until before from is rejected');
        $this->assertTrue($this->refused('money.income.store', ['kind' => 'weekly', 'source' => 'X', 'amount' => '1', 'from_month' => '2027-05']), 'unknown income type is rejected');
        $this->act('money.income.delete', ['id' => (string) $this->val("SELECT id FROM income_plan WHERE source = 'Bonus'")]);
        $this->assertEquals(0.0, IncomePlan::months()[3]['extra'], 'removing a line updates the plan');
    }

    public function test_calendar(): void
    {
        $this->signIn();
        $this->assertSame('Jan 2027', month_label(1));
        $this->assertSame('Feb 2027', month_label(2));
        $this->assertSame(2, month_of_date('2027-02-15'));
        $this->assertSame(['2027-03-01', '2027-03-31'], month_range(3));
    }

    public function test_tasks(): void
    {
        $this->signIn();
        $this->samplePlan();
        $id = (string) $this->val('SELECT MIN(id) FROM tasks');
        $this->act('plan.task.toggle', ['id' => $id, 'done' => '1']);
        $this->assertSame(1, (int) $this->val('SELECT done FROM tasks WHERE id = ?', [$id]), 'task toggles on');
        $this->act('plan.task.toggle', ['id' => $id]);
        $this->assertSame(0, (int) $this->val('SELECT done FROM tasks WHERE id = ?', [$id]), 'and off');
        $this->assertSame('Task added.', $this->act('plan.task.store', ['m' => '3', 'text' => 'My own task'])[0]);
        $this->assertTrue($this->refused('plan.task.store', ['m' => '37', 'text' => 'x']), 'month out of range rejected');
        $this->act('plan.task.toggle', ['id' => $id, 'done' => '1']);
        $this->assertSame('All plan tasks removed. Add your own on Goals → Plan.', $this->act('settings.data.update', [])[0]);
        $this->assertSame(0, (int) $this->val('SELECT COUNT(*) FROM tasks'), 'clearing removes every task');
        $this->assertSame('Review saved.', $this->act('plan.review.update', ['m' => '2', 'note' => 'Okay month', 'mood' => '4'])[0]);
        $this->assertSame(4, (int) $this->val('SELECT mood FROM reviews WHERE m = 2'));
    }
}
