<?php

namespace App\Services\Site;

use App\Support\Site\SiteDb as DB;

/** The debt model (pure functions, ported from the JS version), and its inputs from your data. */
class Simulator
{
    /**
     * Planned income for month $m. $base = ['sure' => [36 amounts], 'future' => [36 amounts]] (index 0 = month 1):
     * fixed and extra income are 'sure', expected future income is 'future'.
     * Slow: future income arrives 2 months late and 25% lower. Strong: future income 20% higher. Base: as planned.
     */
    public static function incomeFor(array $base, string $scenario, int $m): float
    {
        $sure = $base['sure'][$m - 1];
        if ($scenario === 'strong') {
            return $sure + $base['future'][$m - 1] * 1.2;
        }
        if ($scenario === 'cons') {
            return $sure + ($m > 2 ? $base['future'][$m - 3] * 0.75 : 0.0);
        }

        return $sure + $base['future'][$m - 1];
    }

    /**
     * $p: debt, rate, family, personal, neg (bool), rate2, negM   (rates are % per month)
     * $rules: buffer_share, allowance_share, allowance_threshold
     * Each month: living costs (incl. peace allowance) -> buffer until one month of costs -> debt. Afterwards: savings.
     */
    public static function simulate(array $p, array $base, string $scenario, array $rules): array
    {
        $debt = (float) $p['debt'];
        $buf = 0.0;
        $saved = 0.0;
        $totalInt = 0.0;
        $bufTarget = $p['family'] + $p['personal'];
        $rows = [];
        for ($m = 1; $m <= 36; $m++) {
            $inc = self::incomeFor($base, $scenario, $m);
            $allowance = max(0, ($inc - $rules['allowance_threshold']) * $rules['allowance_share']);
            $exp = $p['family'] + $p['personal'] + $allowance;
            $rate = ($p['neg'] && $m >= $p['negM']) ? min($p['rate'], $p['rate2']) : $p['rate']; // a negotiated rate never raises it
            $surplus = $inc - $exp;
            $interest = $toDebt = $toBuf = $toSave = 0.0;
            if ($debt > 0) {
                $interest = $debt * $rate / 100;
                if ($surplus > 0 && $buf < $bufTarget) {
                    $toBuf = min($surplus * $rules['buffer_share'], $bufTarget - $buf);
                }
                $toDebt = $surplus - $toBuf;
                $debt = $debt + $interest - $toDebt;
                if ($debt < 0) {
                    $toSave = -$debt;
                    $toDebt += $debt;
                    $debt = 0.0;
                }
            } else {
                $toSave = max(0, $surplus);
            }
            $buf += $toBuf;
            $saved += $toSave;
            $totalInt += $interest;
            $rows[$m] = compact('m', 'inc', 'exp', 'interest', 'toDebt', 'debt', 'buf') + ['save' => $saved];
        }

        return ['rows' => $rows, 'total_int' => $totalInt];
    }

    public static function summarize(array $p, array $res): array
    {
        $free = $turn = $five = null;
        $prev = (float) $p['debt'];
        $peak = $prev;
        foreach ($res['rows'] as $m => $r) {
            if ($free === null && $r['debt'] <= 0) {
                $free = $m;
            }
            if ($turn === null && $r['debt'] < $prev) {
                $turn = $m;
            }
            if ($five === null && $r['inc'] >= usd(5000)) {
                $five = $m; // the plan's $5,000 goal
            }
            $peak = max($peak, $r['debt']);
            $prev = $r['debt'];
        }
        $last = $res['rows'][36];

        return ['free' => $free, 'turn' => $turn, 'five' => $five, 'peak' => $peak,
            'interest' => $res['total_int'], 'saved' => $last['save'] + $last['buf']];
    }

    /**
     * The debt the plan model starts from, taken from the Debt sheet: each debt's balance on the eve of the plan
     * (or today, before the plan starts; or its starting amount, for a debt that began later), and the rate
     * averaged over those balances. No debts entered means zero debt.
     */
    public static function planDebt(): array
    {
        $eve = month_start(1)->modify('-1 day')->format('Y-m-d');
        $asOf = min(today_ymd(), $eve);
        $total = 0.0;
        $weighted = 0.0;
        foreach (DB::select('SELECT id, rate, opened FROM loans WHERE user_id = ?', [uid()]) as $l) {
            $b = max(0.0, Loans::balance((int) $l['id'], max($asOf, $l['opened'])));
            $total += $b;
            $weighted += $b * $l['rate'];
        }

        return ['debt' => $total, 'rate' => $total > 0 ? $weighted / $total : 0.0];
    }

    public static function params(): array
    {
        $d = self::planDebt();

        return [
            'debt' => $d['debt'], 'rate' => $d['rate'],
            'family' => (float) setting('family', 350), 'personal' => (float) setting('personal', 80),
            'neg' => setting('negotiate', '1') === '1', 'rate2' => (float) setting('rate2', 2.5),
            'negM' => max(1, min(36, (int) setting('neg_month', 3))),
        ];
    }

    public static function rules(): array
    {
        return ['buffer_share' => (float) setting('buffer_share', .2), 'allowance_share' => (float) setting('allowance_share', .1),
            'allowance_threshold' => (float) setting('allowance_threshold', 1000)];
    }

    /** [params, result, summary] for a scenario (default: the one chosen in the simulator). */
    public static function run(?string $scenario = null): array
    {
        $p = self::params();
        $res = self::simulate($p, IncomePlan::baseIncomes(), $scenario ?? (string) setting('scenario', 'base'), self::rules());

        return [$p, $res, self::summarize($p, $res)];
    }
}
