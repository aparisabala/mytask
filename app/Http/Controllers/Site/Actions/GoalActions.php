<?php

namespace App\Http\Controllers\Site\Actions;

use App\Exceptions\Site\UserError;
use App\Http\Controllers\Site\SiteController;
use App\Services\Site\Languages;
use App\Support\Site\Input;
use App\Support\Site\Owner;
use App\Support\Site\SiteDb as DB;

/** Goals: Learn (what you learn, its learning curve, monthly tasks, study log), job and client applications. */
class GoalActions extends SiteController
{
    public function addStudy()
    {
        $langId = Input::own('languages', 'lang_id', 'Unknown learning item.');
        Owner::insert('study_log', ['lang_id' => $langId, 'd' => Input::date(), 'minutes' => (int) Input::num('minutes', 1, 1440),
            'words' => (int) (Input::num('words', 0, 100000, false) ?? 0), 'skill' => Input::str('skill', 30),
            'note' => Input::str('note', 200)]);

        return $this->done('Study time logged.');
    }

    public function deleteStudy()
    {
        Owner::table('study_log')->where('id', Input::id())->delete();

        return $this->done('Entry deleted.');
    }

    public function toggleLangTask()
    {
        $done = Input::has('done') ? 1 : 0;
        DB::update('UPDATE lang_tasks SET done = ?, done_at = CASE WHEN ? = 1 THEN ? ELSE NULL END WHERE user_id = ? AND id = ?', [$done, $done, date('c'), uid(), Input::id()]);

        return $this->done();
    }

    public function addLanguage()
    {
        $template = Input::raw('template');
        if (! isset(Languages::STARTS[$template])) {
            $template = 'own';
        }
        if ($template !== 'chinese' && Input::str('name', 60) === '') {
            throw new UserError('What do you want to learn? Give it a name.');
        }
        $name = Input::str('name', 60);
        $start = Input::month('start', true, 'Choose a start month.');
        $months = $template === 'own' ? (int) Input::num('months', 1, Languages::MONTHS) : Languages::MONTHS;
        $id = Languages::create($template, $name, $start, (int) Input::num('daily_min', 5, 600), $months, Input::str('unit', 30));

        return $this->done("Added with a $months-month learning curve. Change its stages any time under “Learning curve”.", route('site.goals', ['l' => $id]).'#learn');
    }

    public function updateLanguage()
    {
        $id = Input::own('languages');
        $start = Input::month('start', true, 'Choose a start month.');
        $months = (int) Input::num('months', 1, Languages::MONTHS);
        DB::transaction(function () use ($id, $start, $months) {
            Owner::table('languages')->where('id', $id)->update(['name' => Input::str('name', 60, true), 'start' => $start, 'months' => $months,
                'unit' => Input::str('unit', 30) ?: 'lessons', 'daily_min' => (int) Input::num('daily_min', 5, 600)]);
            Languages::fitToMonths($id, $months);
        });

        return $this->done('Saved.');
    }

    /* ---- the learning curve: stages ---- */

    /** Stage fields from the form, checked against the item's length. */
    private function stageFields(int $langId): array
    {
        $months = (int) Owner::table('languages')->where('id', $langId)->value('months');
        $from = (int) Input::num('from_m', 1, $months);
        $to = (int) Input::num('to_m', 1, $months);
        if ($to < $from) {
            throw new UserError('A stage has to end in the same month it starts, or later.');
        }

        return ['name' => Input::str('name', 60, true), 'from_m' => $from, 'to_m' => $to, 'goal' => Input::str('goal', 500),
            'words' => (int) (Input::num('target', 0, 10000000, false) ?? 0), 'exam' => Input::str('exam', 60)];
    }

    public function addStage()
    {
        $langId = Input::own('languages', 'lang_id', 'Unknown learning item.');
        Owner::insert('lang_stages', ['lang_id' => $langId] + $this->stageFields($langId));

        return $this->done('Stage added to the learning curve.');
    }

    public function updateStage()
    {
        $id = Input::own('lang_stages');
        $langId = (int) Owner::table('lang_stages')->where('id', $id)->value('lang_id');
        Owner::table('lang_stages')->where('id', $id)->update($this->stageFields($langId));

        return $this->done('Stage saved.');
    }

    public function deleteStage()
    {
        Owner::table('lang_stages')->where('id', Input::id())->delete();

        return $this->done('Stage removed. Its months and tasks are kept.');
    }

    /* ---- monthly tasks ---- */

    /** A task for one month, or for every month of the stage that month is in. */
    public function addLangTask()
    {
        $langId = Input::own('languages', 'lang_id', 'Unknown learning item.');
        $months = (int) Owner::table('languages')->where('id', $langId)->value('months');
        $m = (int) Input::num('m', 1, $months);
        $text = Input::str('text', 300, true);
        $range = [$m];
        if (Input::raw('scope') === 'stage') {
            $stage = Languages::stageOf(Languages::stages($langId), $m);
            if ($stage) {
                $range = range(max(1, (int) $stage['from_m']), min($months, (int) $stage['to_m']));
            }
        }
        DB::transaction(function () use ($langId, $range, $text) {
            foreach ($range as $mm) {
                $sort = (int) DB::scalar('SELECT COALESCE(MAX(sort), -1) + 1 FROM lang_tasks WHERE user_id = ? AND lang_id = ? AND m = ?', [uid(), $langId, $mm]);
                Owner::insert('lang_tasks', ['lang_id' => $langId, 'm' => $mm, 'sort' => $sort, 'text' => $text]);
            }
        });

        return $this->done(count($range) === 1 ? 'Task added.' : 'Task added to '.count($range).' months.');
    }

    public function editLangTask()
    {
        Owner::table('lang_tasks')->where('id', Input::id())->update(['text' => Input::str('text', 300, true)]);

        return $this->done('Task updated.');
    }

    public function deleteLangTask()
    {
        Owner::table('lang_tasks')->where('id', Input::id())->delete();

        return $this->done('Task deleted.');
    }

    public function deleteLanguage()
    {
        Owner::table('languages')->where('id', Input::id())->delete();

        return $this->done('Language and its study log deleted.', route('site.goals').'#learn');
    }

    public function addJob()
    {
        $status = Input::raw('status') ?: 'applied';
        if (! isset(config('site.job_statuses')[$status])) {
            $status = 'applied';
        }
        Owner::insert('job_applications', ['d' => Input::date(), 'company' => Input::str('company', 120, true), 'role' => Input::str('role', 120),
            'channel' => Input::str('channel', 60), 'status' => $status, 'rate' => Input::num('rate', 0, null, false), 'next_step' => Input::str('next_step', 200)]);

        return $this->done('Application added.');
    }

    public function setJobStatus()
    {
        $status = Input::raw('status');
        if (! isset(config('site.job_statuses')[$status])) {
            throw new UserError('Unknown status.');
        }
        Owner::table('job_applications')->where('id', Input::id())->update(['status' => $status]);

        return $this->done();
    }

    public function deleteJob()
    {
        Owner::table('job_applications')->where('id', Input::id())->delete();

        return $this->done('Application deleted.');
    }
}
