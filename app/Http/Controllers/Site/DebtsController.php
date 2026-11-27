<?php

namespace App\Http\Controllers\Site;

use App\Services\Site\Accounts;
use App\Services\Site\Lending;
use App\Services\Site\Loans;
use App\Services\Site\Simulator;
use Illuminate\Http\Request;
use App\Support\Site\SiteDb as DB;

/** Debts: the money you owe (list, payments, history, month grid), money lent out, and when you'll be debt-free. */
class DebtsController extends SiteController
{
    public function show(Request $request)
    {
        $all = Loans::withBalance('9999-12-31');
        $open = array_values(array_filter($all, fn ($l) => $l['balance'] > 0.005));
        $total = 0.0;
        $intMonth = 0.0;
        foreach ($all as $l) {
            $b = max(0, (float) $l['balance']);
            $total += $b;
            $intMonth += $b * $l['rate'] / 100;
        }
        $startTotal = (float) (DB::scalar('SELECT SUM(principal) FROM loans WHERE user_id = ?', [uid()]) ?? 0);
        $sc = (string) setting('scenario', 'base');
        [$p, $res, $sum] = Simulator::run($sc);

        $lendings = Lending::all();
        $hasAccounts = Accounts::activeCount() > 0;

        return view('site.pages.debts', [
            'total' => $total, 'intMonth' => $intMonth, 'startTotal' => $startTotal, 'open' => $open, 'p' => $p, 'sum' => $sum,
            'sheet' => $this->sheet($request, $all, $open, $total, $intMonth, $startTotal, $hasAccounts),
            'lent' => [
                'open' => array_values(array_filter($lendings, fn ($l) => $l['returned_on'] === null)),
                'done' => array_values(array_filter($lendings, fn ($l) => $l['returned_on'] !== null)),
                'hasAccounts' => $hasAccounts,
            ],
            'sim' => ['sc' => $sc, 'p' => $p, 'res' => $res, 's' => $sum, 'nLoans' => (int) DB::scalar('SELECT COUNT(*) FROM loans WHERE user_id = ?', [uid()])],
        ]);
    }

    /** List of debts, one form for payments to all of them, each debt's history, and a 12-month grid per plan year. */
    private function sheet(Request $request, array $now, array $open, float $total, float $intMonth, float $startTotal, bool $hasAccounts): array
    {
        $last = [];
        foreach (DB::select("SELECT loan_id, d, amount FROM loan_moves WHERE user_id = ? AND kind = 'payment' ORDER BY d, id", [uid()]) as $r) {
            $last[$r['loan_id']] = $r;
        }
        $moves = [];
        foreach (DB::select('SELECT * FROM loan_moves WHERE user_id = ? ORDER BY d DESC, id DESC', [uid()]) as $mv) {
            $moves[$mv['loan_id']][] = $mv;
        }
        $interest = [];
        foreach ($now as $l) {
            if ($l['compounds']) {
                $interest[$l['id']] = Loans::interestThisMonth($l);
            }
        }
        $year = max(1, min(3, (int) $request->query('y', ceil(current_month() / 12))));
        $SHOW = ['balance' => 'Balance at month end', 'paid' => 'Paid', 'interest' => 'Interest paid', 'principal' => 'Principal paid', 'added' => 'Added to balance'];
        $show = isset($SHOW[$request->query('show', '')]) ? $request->query('show') : 'balance';

        return [
            'now' => $now, 'open' => $open, 'total' => $total, 'intMonth' => $intMonth, 'startTotal' => $startTotal,
            'last' => $last, 'moves' => $moves, 'interest' => $interest, 'hasAccounts' => $hasAccounts,
            'year' => $year, 'SHOW' => $SHOW, 'show' => $show, 'grid' => Loans::sheet($year), 'cur' => current_month(),
            'monthEnd' => date('j M', strtotime('last day of this month')),
        ];
    }
}
