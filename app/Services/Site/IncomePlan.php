<?php

namespace App\Services\Site;

use App\Support\Site\SiteDb as DB;

/** Income plan: fixed (every month), extra (one month), future (expected, from a later month). */
class IncomePlan
{
    /** Plan month (1–36) of a 'YYYY-MM' month. */
    public static function monthOf(string $ym): int
    {
        return month_of_date($ym.'-01');
    }

    /** Per plan month: fixed, extra, future and total planned income. Nothing planned means zero. */
    public static function months(): array
    {
        $out = [];
        for ($m = 1; $m <= 36; $m++) {
            $out[$m] = ['fixed' => 0.0, 'extra' => 0.0, 'future' => 0.0, 'total' => 0.0];
        }
        foreach (DB::select('SELECT * FROM income_plan WHERE user_id = ?', [uid()]) as $r) {
            $from = max(1, self::monthOf($r['from_month']));
            $to = $r['kind'] === 'extra' ? self::monthOf($r['from_month']) : ($r['to_month'] ? self::monthOf($r['to_month']) : 36);
            for ($m = $from; $m <= min(36, $to); $m++) {
                $out[$m][$r['kind']] += (float) $r['amount'];
                $out[$m]['total'] += (float) $r['amount'];
            }
        }

        return $out;
    }

    /** The model's income input: sure (fixed + extra) and future, per month, index 0 = month 1. */
    public static function baseIncomes(): array
    {
        $sure = $future = [];
        $back = Lending::returnsByMonth(); // money you lent, expected back
        foreach (self::months() as $m => $r) {
            $sure[] = $r['fixed'] + $r['extra'];
            $future[] = $r['future'] + $back[$m];
        }

        return ['sure' => $sure, 'future' => $future];
    }

    /** Planned income for one plan month (base scenario). */
    public static function planned(int $m): float
    {
        return self::months()[max(1, min(36, $m))]['total'];
    }

    public static function lines(): array
    {
        return DB::select("SELECT * FROM income_plan WHERE user_id = ? ORDER BY FIELD(kind, 'fixed', 'future', 'extra'), from_month, id", [uid()]);
    }
}
