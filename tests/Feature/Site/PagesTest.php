<?php

namespace Tests\Feature\Site;

use App\Support\Site\Chart;
use App\Support\Site\SiteDb as DB;
use Tests\SiteTestCase;

/** Every page renders, with and without data; forms come back to their page; downloads. */
class PagesTest extends SiteTestCase
{
    private function addData(): void
    {
        $this->samplePlan();
        DB::insert("INSERT INTO loans(user_id, lender, principal, rate, opened, compounds, notes) VALUES (?, 'Uncle', 500000, 3.5, '2026-06-01', 1, ''), (?, 'Bank', 200000, 2, '2026-06-01', 0, '')", [uid(), uid()]);
        DB::insert("INSERT INTO loan_moves(user_id, loan_id, d, kind, amount, interest, note) VALUES (?, 1, '2026-10-05', 'payment', 20000, 17500, 'Oct')", [uid()]);
        $this->act('account_add', ['name' => 'BRAC Bank', 'kind' => 'bank', 'amount' => '50000', 'd' => '2026-11-01']);
        $this->act('account_add', ['name' => 'bKash', 'kind' => 'mobile', 'amount' => '1000', 'd' => '2026-11-01']);
        $this->act('entry_add', ['d' => today_ymd(), 'cat' => 'income|Freelance', 'amount' => '20000', 'note' => 'Invoice <b>#4</b>', 'account_id' => '1']);
        $this->act('entry_add', ['d' => today_ymd(), 'cat' => 'expense|Family', 'amount' => '3000', 'note' => '', 'account_id' => '']);
        $this->act('income_plan_add', ['kind' => 'fixed', 'source' => 'Job', 'category' => 'Main contract', 'amount' => '60000', 'from_month' => '2026-10', 'to_month' => '', 'note' => '']);
        $this->act('payment_add', ['title' => 'Rent', 'amount' => '15000', 'due' => today_ymd(), 'repeat_kind' => 'monthly', 'remind_days' => '10', 'note' => '', 'loan_id' => '1']);
        $this->act('lend_add', ['borrower' => 'Karim', 'amount' => '10000', 'rate' => '2', 'lent_on' => '2026-08-01', 'due' => '2026-10-01', 'note' => '', 'account_id' => '1']);
        $this->act('job_add', ['d' => today_ymd(), 'company' => 'Acme', 'role' => 'Dev', 'channel' => 'LinkedIn', 'status' => 'applied', 'rate' => '', 'next_step' => '']);
        $lang = (string) $this->val('SELECT id FROM languages LIMIT 1');
        $this->act('study_add', ['lang_id' => $lang, 'd' => today_ymd(), 'minutes' => '20', 'words' => '5', 'skill' => 'Vocabulary', 'note' => '']);
        $this->act('review_save', ['m' => '1', 'note' => 'ok', 'mood' => '3']);
    }

    public function test_pages_render_empty(): void
    {
        $this->signIn();
        $this->get(route('site.home'))->assertOk()->assertSee('Needs attention')->assertSee('36 months');
        $this->get(route('site.money'))->assertOk()->assertSee('No accounts yet');
        $this->get(route('site.debts'))->assertOk()->assertSee('No debts yet');
        $this->get(route('site.goals'))->assertOk()->assertSee('Nothing to learn yet')->assertDontSee('Chinese (Mandarin)');
        $this->get(route('site.home'))->assertOk()->assertSee('No tasks for this month yet');
        $this->get(route('site.settings'))->assertOk()->assertSee('Email reminders')->assertSee('tester@example.com');
    }

    public function test_pages_render_with_data(): void
    {
        $this->signIn();
        $this->addData();
        $home = $this->get(route('site.home'))->assertOk();
        $home->assertSee('Karim was due to pay back', false)->assertSee('Invoice &lt;b&gt;#4&lt;/b&gt;', false)->assertDontSee('Invoice <b>#4</b>', false);
        $this->get(route('site.money'))->assertOk()->assertSee('BRAC Bank')->assertSee('Rent')->assertSee('Mark paid');
        $this->get(route('site.money', ['a' => 2, 'm' => 1, 'y' => 1]))->assertOk()->assertSee('bKash: activity');
        $this->get(route('site.debts'))->assertOk()->assertSee('Uncle')->assertSee('Record payments')->assertSee('Interest adds up');
        $this->get(route('site.debts', ['y' => 1, 'show' => 'paid']))->assertOk()->assertSee('Totals of what you recorded');
        $this->get(route('site.goals', ['m' => 2, 's' => 'applied', 'lm' => 3]))->assertOk()->assertSee('Acme')->assertSee('Month 2');
        $this->get(route('site.settings'))->assertOk();
    }

    public function test_form_comes_back_to_its_page_with_a_message(): void
    {
        $this->signIn();
        $back = route('site.money', ['m' => 3]);
        $this->post(route('site.entry_add'), ['d' => today_ymd(), 'cat' => 'income|SaaS', 'amount' => '5', 'back' => $back])->assertRedirect($back);
        $this->get($back)->assertSee('Income added.');
        $this->post(route('site.entry_add'), ['d' => today_ymd(), 'cat' => 'income|Nope', 'amount' => '5', 'back' => $back])->assertRedirect($back);
        $this->get($back)->assertSee('Choose a type from the list.');
    }

    public function test_downloads(): void
    {
        $this->signIn();
        $this->addData();
        $csv = $this->get(route('site.export', 'entries'));
        $csv->assertOk()->assertHeader('content-type', 'text/csv; charset=utf-8');
        $body = $csv->streamedContent();
        $this->assertStringStartsWith("\xEF\xBB\xBFdate,kind,category,amount,note", $body);
        $this->assertStringContainsString('Freelance', $body);
        $this->get(route('site.export', 'nope'))->assertNotFound();
        $sql = $this->get(route('site.backup'))->assertOk()->streamedContent();
        $this->assertStringContainsString('REPLACE INTO `loans`', $sql);
        $this->assertStringContainsString("'Uncle'", $sql);
    }

    public function test_chart(): void
    {
        $this->signIn(); // month labels come from the plan's start
        $svg = (string) Chart::svg([['name' => 'X', 'color' => 'var(--accent)', 'type' => 'bar', 'data' => [1 => 100.0, 2 => null]]], 6);
        $this->assertTrue(str_contains($svg, '<svg') && str_contains($svg, 'legend'), 'chart renders svg with legend');
    }
}
