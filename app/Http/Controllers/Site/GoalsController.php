<?php

namespace App\Http\Controllers\Site;

use App\Services\Site\Actuals;
use App\Services\Site\IncomePlan;
use App\Services\Site\Languages;
use App\Services\Site\Plan;
use App\Services\Site\Simulator;
use Illuminate\Http\Request;
use App\Support\Site\SiteDb as DB;

/** Goals: the 36-month plan (tasks per month), job and client applications, and languages. */
class GoalsController extends SiteController
{
    public function show(Request $request)
    {
        $cm = current_month();
        [$tn, $td] = Plan::taskCounts()[$cm] ?? [0, 0];
        $langs = Languages::all();
        $lg = $langs[0] ?? null;
        $nextExam = null;
        if ($lg) {
            $raw = max(1, Languages::monthOf($lg, today_ymd()));
            foreach (Languages::stages((int) $lg['id']) as $s) {
                if ($s['exam'] !== '' && (int) $s['to_m'] >= $raw) {
                    $nextExam = [$s['exam'], Languages::monthLabel($lg, (int) $s['to_m'])];
                    break;
                }
            }
        }

        return view('site.pages.goals', [
            'cm' => $cm, 'tn' => $tn, 'td' => $td,
            'week' => (int) DB::scalar('SELECT COUNT(*) FROM job_applications WHERE user_id = ? AND d >= ?', [uid(), monday_this_week()]),
            'lg' => $lg, 'lp' => $lg ? Languages::progress($lg) : null, 'nextExam' => $nextExam,
            'plan' => $this->plan($request),
            'jobs' => $this->jobs($request),
            'learn' => $this->learn($request, $langs),
        ]);
    }

    private function plan(Request $request): array
    {
        $m = max(1, min(36, (int) $request->query('m', current_month())));
        $counts = Plan::taskCounts();
        [, $res] = Simulator::run('base');

        return [
            'm' => $m,
            'month' => Plan::month($m),
            'phase' => Plan::phaseOf($m),
            'tasks' => Plan::tasks($m),
            'counts' => $counts,
            'review' => Plan::review($m) ?? ['note' => '', 'mood' => null],
            'act' => Actuals::month($m),
            'model' => $res['rows'][$m],
            'target' => IncomePlan::planned($m),
            'cur' => current_month(),
            'allN' => array_sum(array_column($counts, 0)),
            'allD' => array_sum(array_column($counts, 1)),
        ];
    }

    private function jobs(Request $request): array
    {
        $status = (string) $request->query('s', '');
        $statuses = config('site.job_statuses');
        $funnel = array_column(DB::select('SELECT status, COUNT(*) n FROM job_applications WHERE user_id = ? GROUP BY status', [uid()]), 'n', 'status');
        $total = array_sum($funnel);
        [$from, $to] = data_range(current_month());

        return [
            'status' => $status,
            'jobs' => isset($statuses[$status])
                ? DB::select('SELECT * FROM job_applications WHERE user_id = ? AND status = ? ORDER BY d DESC, id DESC', [uid(), $status])
                : DB::select('SELECT * FROM job_applications WHERE user_id = ? ORDER BY d DESC, id DESC LIMIT 200', [uid()]),
            'funnel' => $funnel,
            'total' => $total,
            'thisMonth' => (int) DB::scalar('SELECT COUNT(*) FROM job_applications WHERE user_id = ? AND d BETWEEN ? AND ?', [uid(), $from, $to]),
            'week' => (int) DB::scalar('SELECT COUNT(*) FROM job_applications WHERE user_id = ? AND d >= ?', [uid(), monday_this_week()]),
            'reached' => ($funnel['interview'] ?? 0) + ($funnel['offer'] ?? 0) + ($funnel['hired'] ?? 0),
        ];
    }

    /** What you learn: each with its own timeline and learning curve (stages, checkpoints), monthly tasks and a study log. */
    private function learn(Request $request, array $langs): array
    {
        $lid = (int) $request->query('l', $langs[0]['id'] ?? 0);
        $lang = null;
        foreach ($langs as $x) {
            if ((int) $x['id'] === $lid) {
                $lang = $x;
            }
        }
        $lang ??= $langs[0] ?? null;
        if (! $lang) {
            return ['langs' => $langs, 'lang' => null];
        }

        $id = (int) $lang['id'];
        $stages = Languages::stages($id);
        $cur = Languages::currentMonth($lang);
        $raw = Languages::monthOf($lang, today_ymd());
        $LM = Languages::months($lang);
        $m = max(1, min($LM, (int) $request->query('lm', $cur)));
        $tasks = DB::select('SELECT * FROM lang_tasks WHERE user_id = ? AND lang_id = ? AND m = ? ORDER BY sort, id', [uid(), $id, $m]);
        $taskCounts = [];
        foreach (DB::select('SELECT m, COUNT(*) n, SUM(done) d FROM lang_tasks WHERE user_id = ? AND lang_id = ? GROUP BY m', [uid(), $id]) as $r) {
            $taskCounts[(int) $r['m']] = [(int) $r['n'], (int) $r['d']];
        }
        $exams = [];
        foreach ($stages as $s) {
            if ($s['exam'] !== '') {
                $exams[(int) $s['to_m']] = $s['exam'];
            }
        }
        $p = Languages::progress($lang);

        return [
            'langs' => $langs, 'lang' => $lang, 'id' => $id, 'stages' => $stages, 'cur' => $cur, 'raw' => $raw, 'm' => $m,
            'stage' => Languages::stageOf($stages, $m), 'curStage' => Languages::stageOf($stages, $cur), 'p' => $p,
            'tasks' => $tasks, 'doneN' => count(array_filter($tasks, fn ($t) => $t['done'])), 'taskCounts' => $taskCounts,
            'exams' => $exams,
            'log' => DB::select('SELECT * FROM study_log WHERE user_id = ? AND lang_id = ? ORDER BY d DESC, id DESC LIMIT 12', [uid(), $id]),
            'LM' => $LM, 'unit' => (string) ($lang['unit'] ?? 'words'),
            'monthLabels' => array_combine(range(1, $LM), array_map(fn ($i) => Languages::monthLabel($lang, $i), range(1, $LM))),
        ];
    }
}
