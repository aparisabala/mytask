<?php

namespace App\Http\Controllers\Site;

use App\Services\Site\Accounts;
use App\Services\Site\Actuals;
use App\Services\Site\IncomePlan;
use App\Services\Site\Mailer;
use App\Services\Site\Payments;
use Illuminate\Http\Request;
use App\Support\Site\SiteDb as DB;

/** Money: what you have (balances), this month in and out, payments coming up, and the income you plan. */
class MoneyController extends SiteController
{
    public function show(Request $request)
    {
        $cm = current_month();
        $open = Payments::open(30);

        return view('site.pages.money', [
            'cm' => $cm,
            'act' => Actuals::month($cm),
            'hasAccounts' => Accounts::activeCount() > 0,
            'accountCount' => Accounts::activeCount(),
            'have' => Accounts::total(),
            'late' => count(array_filter($open, fn ($o) => $o['days'] < 0)),
            'next' => Payments::next($open),
            'planned' => IncomePlan::planned($cm),
            'balances' => $this->balances($request),
            'costs' => $this->costs($request),
            'payments' => $this->payments(),
            'income' => $this->income($request),
        ]);
    }

    /** How much is in each place you keep money (bank, mobile wallet, cash), and in total. */
    private function balances(Request $request): array
    {
        $accts = Accounts::withBalance();
        $sel = (int) $request->query('a', $accts[0]['id'] ?? 0);
        $selAcct = null;
        foreach ($accts as $a) {
            if ((int) $a['id'] === $sel) {
                $selAcct = $a;
            }
        }

        return [
            'accts' => $accts,
            'total' => array_sum(array_column($accts, 'balance')),
            'sel' => $sel,
            'selAcct' => $selAcct,
            'activity' => $selAcct ? Accounts::activity((int) $selAcct['id']) : [],
            'transfers' => DB::select('SELECT t.*, f.name AS from_name, tt.name AS to_name FROM transfers t JOIN accounts f ON f.id = t.from_id JOIN accounts tt ON tt.id = t.to_id WHERE t.user_id = ? ORDER BY t.d DESC, t.id DESC LIMIT 8', [uid()]),
            'WHAT' => ['set' => 'Balance set', 'income' => 'Income', 'expense' => 'Cost', 'loan' => 'Debt payment', 'in' => 'Transfer in', 'out' => 'Transfer out', 'lent' => 'Lent out', 'borrow' => 'Borrowed'],
        ];
    }

    /** Income and costs for one month, by source and type, and the list of entries. */
    private function costs(Request $request): array
    {
        $m = max(1, min(36, (int) $request->query('m', current_month())));
        [$from, $to] = data_range($m);

        return [
            'm' => $m,
            'rows' => Actuals::entries($from, $to),
            'inc' => Actuals::categoryTotals('income', $from, $to),
            'exp' => Actuals::categoryTotals('expense', $from, $to),
            'act' => Actuals::month($m),
        ];
    }

    /** Due dates to keep track of, with one email reminder each (default 10 days before). */
    private function payments(): array
    {
        return [
            'open' => Payments::open(90),
            'recentPaid' => array_values(array_filter(Payments::schedule(date('Y-m-d', strtotime('-60 days')), date('Y-m-d', strtotime('+90 days'))), fn ($o) => $o['paid'])),
            'payments' => DB::select('SELECT p.*, l.lender FROM payments p LEFT JOIN loans l ON l.id = p.loan_id WHERE p.user_id = ? ORDER BY p.due, p.id', [uid()]),
            'loans' => DB::select('SELECT id, lender FROM loans WHERE user_id = ? ORDER BY lender', [uid()]),
            'mailOn' => Mailer::ready(),
            'mailErr' => (string) setting('reminders_error', ''),
        ];
    }

    /** What you expect to earn each month: fixed (every month), extra (one month), future (expected later). */
    private function income(Request $request): array
    {
        $months = IncomePlan::months();
        $cm = current_month();
        $started = month_of_date(today_ymd()) >= 1;
        $year = max(1, min(3, (int) $request->query('y', ceil($cm / 12))));
        $first = ($year - 1) * 12 + 1;
        $actual = [];
        for ($m = $first; $m <= $first + 11; $m++) {
            $actual[$m] = ($m <= $cm && ($started || $m === 1)) ? Actuals::month($m)['income'] : null;
        }

        return [
            'months' => $months,
            'lines' => IncomePlan::lines(),
            'cm' => $cm,
            'year' => $year,
            'first' => $first,
            'actual' => $actual,
            'KIND_NOTE' => [
                'fixed' => 'Same amount every month: salary, a retainer, rent you receive.',
                'extra' => 'A one-off amount in one month: a bonus, a project payment, a sale.',
                'future' => 'Income you expect to start later and aren’t sure of yet: a contract you’re applying for, a new client.',
            ],
        ];
    }
}
