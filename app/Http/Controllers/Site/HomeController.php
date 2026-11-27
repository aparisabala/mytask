<?php

namespace App\Http\Controllers\Site;

use App\Services\Site\Accounts;
use App\Services\Site\Actuals;
use App\Services\Site\IncomePlan;
use App\Services\Site\Languages;
use App\Services\Site\Lending;
use App\Services\Site\Loans;
use App\Services\Site\Payments;
use App\Services\Site\Plan;
use App\Services\Site\Setup;
use App\Services\Site\Simulator;
use App\Support\Site\SiteDb as DB;

/** Home: how things are going (Status), this month (tasks, recent money), and progress over time (charts). */
class HomeController extends SiteController
{
    public function show()
    {
        return view('site.pages.home', $this->data());
    }

    private function data(): array
    {
        $cm = current_month();
        $hasAccounts = Accounts::activeCount() > 0;
        $late = count(array_filter(Payments::open(0), fn ($o) => $o['days'] < 0));

        return [
            'cm' => $cm,
            'month' => Plan::month($cm),
            'phase' => Plan::phaseOf($cm),
            'act' => Actuals::month($cm),
            'target' => IncomePlan::planned($cm),
            'have' => Accounts::total(),
            'hasAccounts' => $hasAccounts,
            'owed' => Loans::total(),
            'next' => Payments::next(Payments::open(60)),
            'setup' => Setup::checklist(),
            'late' => $late,
            'overview' => $this->overview(),
            'dashboard' => $this->dashboard(),
            'report' => $this->report(),
        ];
    }

    /** Status: one verdict per area (debt, income, cash, interest, tasks, applications, check-ins), what needs attention, the 36-month path. */
    private function overview(): array
    {
        $cm = current_month();
        $started = month_of_date(today_ymd()) >= 1;
        $phase = Plan::phaseOf($cm);
        $month = Plan::month($cm);
        [$p, $res, $sum] = Simulator::run('base');
        $act = Actuals::month($cm);
        [$from, $to] = data_range($cm);
        $target = (float) $res['rows'][$cm]['inc'];

        // Share of the current month gone (0 before the plan starts).
        $days = (int) month_start($cm)->format('t');
        $elapsed = $started ? min(1, ((int) date('j') - 0.5) / $days) : 0.0;

        $loans = Loans::withBalance();
        $debt = Loans::total();
        $interestNow = Loans::interestNow($loans);
        $model = (float) $res['rows'][$cm]['debt'];
        $counts = Plan::taskCounts();
        [$tn, $td] = $counts[$cm] ?? [0, 0];
        $overdue = (int) DB::scalar('SELECT COUNT(*) FROM tasks WHERE user_id = ? AND m < ? AND done = 0', [uid(), $cm]);
        $appsMonth = (int) DB::scalar('SELECT COUNT(*) FROM job_applications WHERE user_id = ? AND d BETWEEN ? AND ?', [uid(), $from, $to]);
        $appsWeek = (int) DB::scalar('SELECT COUNT(*) FROM job_applications WHERE user_id = ? AND d >= ?', [uid(), monday_this_week()]);
        $live = (int) DB::scalar("SELECT COUNT(*) FROM job_applications WHERE user_id = ? AND status IN ('interview','offer')", [uid()]);
        $lastReview = $cm > 1 ? Plan::review($cm - 1) : null;

        /* Each row: [area, status ok|warn|bad|none, headline, detail, advice when not ok, link, link text] */
        $rows = [];

        if (! $loans) {
            $rows[] = ['Debt', 'ok', money(0), 'No debts entered. Add one on Debts and it counts from then on.', '', route('site.debts'), 'Debts'];
        } else {
            $gap = $debt - $model;
            $st = $gap <= $model * 0.02 + 1 ? 'ok' : ($gap <= $model * 0.10 ? 'warn' : 'bad');
            $prevEnd = $cm > 1 ? Loans::total(month_end($cm - 1)->format('Y-m-d')) : null;
            $trend = $prevEnd !== null ? ' · '.($debt < $prevEnd ? 'down ' : 'up ').money(abs($debt - $prevEnd)).' this month' : '';
            $rows[] = ['Debt', $st, money($debt), 'Plan for end of '.month_label($cm).': '.money($model).$trend,
                'Debt is '.money($gap).' above the plan. Put any extra income toward the '.($loans[0]['lender'] ?? 'highest-rate').' loan first.', route('site.debts'), 'Debts'];
        }

        if ($target <= 0) {
            $rows[] = ['Income', 'none', money($act['income']), 'No income planned for '.month_label($cm).'.',
                'Add your income plan (fixed, extra and future income) so there is a target to compare with.', route('site.money').'#plan', 'Income plan'];
        } elseif (! $started) {
            $rows[] = ['Income', 'none', money($act['income']), 'Plan starts '.month_label(1).'. Target then: '.money($target).'/month.', '', route('site.money').'#plan', 'Income plan'];
        } else {
            $ratio = $target > 0 ? $act['income'] / $target : 1;
            $st = $ratio >= 0.95 ? 'ok' : ($ratio >= $elapsed * 0.8 || $elapsed < 0.5 ? 'warn' : 'bad');
            $rows[] = ['Income', $st, money($act['income']), round($ratio * 100).'% of the '.money($target).' target, '.round($elapsed * 100).'% of the month gone',
                'Income is behind the target. Check the “If behind” advice for '.fx($phase['name']).' on the Plan page.', route('site.money').'#month', 'Money'];
        }

        $rows[] = ['Left over', $act['net'] < 0 ? 'bad' : 'ok', money($act['net'], true), 'Income − living costs − loan payments this month',
            'This month costs more than it brings in. Cut a cost or move a payment date before borrowing more.', route('site.money').'#month', 'Money'];

        if ($debt > 0) {
            $share = $target > 0 ? $interestNow / $target : 0;
            $st = $share < 0.25 ? 'ok' : ($share < 0.5 ? 'warn' : 'bad');
            $rows[] = ['Interest', $st, money($interestNow).'/mo', round($share * 100).'% of this month’s income target',
                'Interest eats a big share of income. Ask the highest-rate lender for a lower rate, then update it on Debts.', route('site.debts'), 'Debts'];
        }

        if ($tn > 0) {
            $done = $td / $tn;
            $st = ! $started || $done >= $elapsed - 0.15 ? 'ok' : ($done >= $elapsed - 0.4 ? 'warn' : 'bad');
            $rows[] = ['Tasks', $st, "$td / $tn", 'Done this month'.($overdue ? " · $overdue left open from earlier months" : ''),
                'Tasks are behind the calendar. Pick the one that brings money in soonest and do it today.', route('site.goals', ['m' => $cm]), 'Plan'];
        }

        $st = $appsWeek > 0 ? 'ok' : ($appsMonth > 0 || $elapsed < 0.25 ? 'warn' : 'bad');
        $rows[] = ['Applications', $st, (string) $appsMonth, "This month · $appsWeek this week".($live ? " · $live in interview or offer" : ''),
            'No applications this week. Send at least one today. Steady applying is what turns into income.', route('site.goals').'#jobs', 'Jobs'];

        if ($cm > 1) {
            $rows[] = ['Check-in', $lastReview && trim((string) $lastReview['note']) !== '' ? 'ok' : 'warn',
                $lastReview && $lastReview['mood'] ? str_repeat('●', (int) $lastReview['mood']).str_repeat('○', 5 - (int) $lastReview['mood']) : '—',
                'Review of '.month_label($cm - 1),
                'Write a short review of last month: what worked, what didn’t, how you feel.', route('site.goals', ['m' => $cm - 1]), 'Plan'];
        }

        // Money you lent that should have come back by now.
        foreach (Lending::all(true) as $l) {
            if ($l['days'] >= 0) {
                continue;
            }
            $rows[] = ['Lent out', 'warn', money($l['expected']), $l['borrower'].' · was due '.date('j M', strtotime($l['due'])),
                $l['borrower'].' was due to pay back '.money($l['expected']).' '.plural_days(abs($l['days'])).' ago. Follow up, or change the date so your debt-free date stays honest.',
                route('site.debts').'#lent', 'Lent out'];
        }
        // Payment dates: late or due within 3 days.
        foreach (Payments::open(3) as $o) {
            $late = $o['days'] < 0;
            $rows[] = ['Payment', $late ? 'bad' : 'warn', $o['payment']['amount'] !== null ? money((float) $o['payment']['amount']) : '—',
                $o['payment']['title'].' · due '.date('j M', strtotime($o['due'])),
                $o['payment']['title'].($late ? ' is '.plural_days(abs($o['days'])).' late.' : ($o['days'] === 0 ? ' is due today.' : ' is due in '.plural_days($o['days']).'.'))
                .' Pay it, then mark it paid.', route('site.money').'#upcoming', 'Payment dates'];
        }
        foreach (Languages::all() as $lg) {
            [$st, $detail] = Languages::status($lg);
            $stg = Languages::stageOf(Languages::stages((int) $lg['id']), Languages::currentMonth($lg));
            $rows[] = [$lg['name'], $st, Languages::progress($lg)['week'].' min', $detail.($stg ? ' · '.$stg['name'] : ''),
                "Behind on {$lg['name']} this week. A short session today keeps the streak alive; {$lg['daily_min']} minutes is enough.", route('site.goals', ['l' => $lg['id']]), 'Learn'];
        }

        $order = ['bad' => 0, 'warn' => 1, 'none' => 2];
        $attention = array_values(array_filter($rows, fn ($r) => in_array($r[1], ['warn', 'bad', 'none'], true) && $r[4] !== ''));
        usort($attention, fn ($a, $b) => $order[$a[1]] <=> $order[$b[1]]);
        // Debts where unpaid interest is added at month end: warn while this month's interest is still unpaid.
        $monthEnd = date('j M', strtotime('last day of this month'));
        foreach ($loans as $l) {
            if (! $l['compounds'] || $l['balance'] <= 0.005) {
                continue;
            }
            [$mDue, $mPaid] = Loans::interestThisMonth($l);
            if ($mDue - $mPaid < 1) {
                continue;
            }
            $attention[] = ['Interest', 'bad', '', '', money($mDue - $mPaid).' interest to '.$l['lender']." is unpaid this month. If it isn't paid by $monthEnd, it's added to the debt and starts earning interest too.", route('site.debts'), 'Record payment'];
        }

        // 36-month strip: past months scored on income vs target.
        $strip = [];
        for ($m = 1; $m <= 36; $m++) {
            $state = 'future';
            if ($started && $m < $cm) {
                $a = Actuals::month($m);
                $t = $res['rows'][$m]['inc'];
                $state = $t <= 0 ? 'future' : ($a['income'] >= $t * 0.95 ? 'ok' : ($a['income'] >= $t * 0.7 ? 'warn' : 'bad'));
            } elseif ($m === $cm) {
                $state = 'now';
            }
            $strip[$m] = $state;
        }

        [$paid, $intPaid] = Actuals::paidToLenders();

        return [
            'cm' => $cm, 'started' => $started, 'phase' => $phase, 'month' => $month, 'p' => $p, 'sum' => $sum,
            'rows' => $rows, 'attention' => $attention, 'strip' => $strip, 'phases' => Plan::phases(),
            'okN' => count(array_filter($rows, fn ($r) => $r[1] === 'ok')),
            'scored' => count(array_filter($rows, fn ($r) => $r[1] !== 'none')),
            'paid' => $paid, 'intPaid' => $intPaid,
            'LABEL' => ['ok' => 'On track', 'warn' => 'Watch', 'bad' => 'Behind', 'none' => 'No data'],
        ];
    }

    /** This month: its tasks and the most recent income and costs. */
    private function dashboard(): array
    {
        $cm = current_month();
        $tasks = Plan::tasks($cm);

        return [
            'cm' => $cm,
            'month' => Plan::month($cm),
            'tasks' => $tasks,
            'doneN' => count(array_filter($tasks, fn ($t) => $t['done'])),
            'recent' => Actuals::entries(limit: 6),
        ];
    }

    /** Progress: income and debt against the plan, month by month, and where money came from and went. */
    private function report(): array
    {
        $upto = max(1, min(36, month_of_date(today_ymd())));
        $n = max($upto, 6);
        [, $res] = Simulator::run('base');
        $rows = [];
        $actInc = $tgtInc = $actDebt = $modelDebt = [];
        for ($m = 1; $m <= $n; $m++) {
            $a = Actuals::month($m);
            $target = (float) $res['rows'][$m]['inc'];
            $rows[$m] = $a + ['target' => $target, 'model' => $res['rows'][$m]['debt']];
            $actInc[$m] = $a['started'] ? $a['income'] : null;
            $tgtInc[$m] = $target;
            $actDebt[$m] = $a['debt'];
            $modelDebt[$m] = $res['rows'][$m]['debt'];
        }
        [$from] = data_range(1);
        $to = month_range($upto)[1];
        $streams = Actuals::categoryTotals('income', $from, $to);
        $costs = Actuals::categoryTotals('expense', $from, $to);
        $incTotal = array_sum(array_column($streams, 'total'));
        $top = $streams[0] ?? null;

        return [
            'upto' => $upto, 'n' => $n, 'rows' => $rows,
            'actInc' => $actInc, 'tgtInc' => $tgtInc, 'actDebt' => $actDebt, 'modelDebt' => $modelDebt,
            'streams' => $streams, 'costs' => $costs, 'incTotal' => $incTotal,
            'expTotal' => array_sum(array_column($costs, 'total')),
            'top' => $top, 'topShare' => $top && $incTotal > 0 ? $top['total'] / $incTotal * 100 : 0,
            'counts' => Plan::taskCounts(),
            'funnel' => array_column(DB::select('SELECT status, COUNT(*) n FROM job_applications WHERE user_id = ? GROUP BY status', [uid()]), 'n', 'status'),
            'moods' => array_column(DB::select('SELECT m, mood FROM reviews WHERE user_id = ? AND mood IS NOT NULL', [uid()]), 'mood', 'm'),
        ];
    }
}
