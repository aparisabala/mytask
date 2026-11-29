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
        $this->act('money.account.store', ['name' => 'BRAC Bank', 'kind' => 'bank', 'amount' => '50000', 'd' => '2026-11-01']);
        $this->act('money.account.store', ['name' => 'bKash', 'kind' => 'mobile', 'amount' => '1000', 'd' => '2026-11-01']);
        $this->act('money.entry.store', ['d' => today_ymd(), 'cat' => 'income|Freelance', 'amount' => '20000', 'note' => 'Invoice <b>#4</b>', 'account_id' => '1']);
        $this->act('money.entry.store', ['d' => today_ymd(), 'cat' => 'expense|Family', 'amount' => '3000', 'note' => '', 'account_id' => '']);
        $this->act('money.income.store', ['kind' => 'fixed', 'source' => 'Job', 'category' => 'Main contract', 'amount' => '60000', 'from_month' => '2026-10', 'to_month' => '', 'note' => '']);
        $this->act('money.payment.store', ['title' => 'Rent', 'amount' => '15000', 'due' => today_ymd(), 'repeat_kind' => 'monthly', 'remind_days' => '10', 'note' => '', 'loan_id' => '1']);
        $this->act('debts.lent.store', ['borrower' => 'Karim', 'amount' => '10000', 'rate' => '2', 'lent_on' => '2026-08-01', 'due' => '2026-10-01', 'note' => '', 'account_id' => '1']);
        $this->act('goals.job.store', ['d' => today_ymd(), 'company' => 'Acme', 'role' => 'Dev', 'channel' => 'LinkedIn', 'status' => 'applied', 'rate' => '', 'next_step' => '']);
        $lang = (string) $this->val('SELECT id FROM languages LIMIT 1');
        $this->act('goals.study.store', ['lang_id' => $lang, 'd' => today_ymd(), 'minutes' => '20', 'words' => '5', 'skill' => 'Vocabulary', 'note' => '']);
        $this->act('plan.review.update', ['m' => '1', 'note' => 'ok', 'mood' => '3']);
    }

    /** The site panel loads jQuery, then the PX helper, then app.js and the page's PX call scripts. */
    public function test_pages_load_jquery_and_px(): void
    {
        $this->signIn();
        $html = (string) $this->get(route('site.settings'))->assertOk()->getContent();
        $this->assertStringContainsString('<meta name="_token"', $html, 'PX sends the CSRF token from this tag');
        $order = ['jquery.min.js', 'js/px/px.js', 'js/site/app.js', 'js/site/settings/calls/settingPlanUpdate.js'];
        $at = array_map(fn ($src) => strpos($html, $src), $order);
        $this->assertNotContains(false, $at, 'every script is on the page');
        $this->assertSame($at, array_values(array_unique($at)), 'no script twice');
        $sorted = $at;
        sort($sorted);
        $this->assertSame($sorted, $at, 'jQuery, then PX, then the page scripts');
        // (the email form only shows once the site has a mail server)
        foreach (['frmSettingPlanUpdate', 'frmUserPasswordUpdate', 'frmTaskDataUpdate'] as $form) {
            $this->assertStringContainsString('id="'.$form.'"', $html);
        }
    }

    /**
     * Every form on the signed-in pages saves through PX (only Sign out, which leaves the app, posts the classic
     * way), each has its own id, and
     * the JS file that wires up its class (frm-<group>-<form>-<action>) is on the page.
     */
    public function test_every_form_is_a_px_form(): void
    {
        $this->signIn();
        $this->addData();
        // (Settings gives its forms fixed ids; see test_pages_load_jquery_and_px.)
        foreach (['home', 'money', 'money?a=1', 'debts', 'goals', 'goals?m=2'] as $page) {
            $html = (string) $this->get(url($page))->assertOk()->getContent();
            preg_match_all('/<form[^>]+method="post"[^>]*>/i', $html, $classic);
            $this->assertSame(1, count($classic[0]), "$page: only Sign out posts the classic way");
            $this->assertStringContainsString('class="signout"', $classic[0][0]);
            preg_match_all('/<form id="([^"]+)" class="frm-([a-z-]+)-([a-z]+)\b/', $html, $forms, PREG_SET_ORDER);
            $this->assertNotEmpty($forms, "$page has PX forms");
            $ids = array_column($forms, 1);
            $this->assertSame($ids, array_values(array_unique($ids)), "$page: every form has its own id");
            foreach ($forms as [, , $group]) {
                $folder = 'js/site/'.explode('-', $group)[0].'/calls/';
                $this->assertStringContainsString($folder, $html, "$page loads $folder");
            }
        }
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
        $saved = $this->pxJson('money.entry.store', ['d' => today_ymd(), 'cat' => 'income|SaaS', 'amount' => '5'], ['Referer' => $back]);
        $this->assertSame('money?m=3', $saved['data']['extraData']['redirect'] ?? null);
        $this->get($back)->assertSee('Income added.');
        $this->assertSame(['Choose a type from the list.', 'err'], $this->act('money.entry.store', ['d' => today_ymd(), 'cat' => 'income|Nope', 'amount' => '5']));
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
