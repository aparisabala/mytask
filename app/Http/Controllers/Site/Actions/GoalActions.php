<?php

namespace App\Http\Controllers\Site\Actions;

use App\Exceptions\Site\UserError;
use App\Http\Controllers\Site\SiteController;
use App\Services\Site\Languages;
use App\Support\Site\Input;
use App\Support\Site\Owner;
use App\Support\Site\SiteDb as DB;

/** Goals: language study log and timeline, job and client applications. */
class GoalActions extends SiteController
{
    public function addStudy()
    {
        $langId = Input::own('languages', 'lang_id', 'Unknown language.');
        $skill = Input::raw('skill');
        Owner::insert('study_log', ['lang_id' => $langId, 'd' => Input::date(), 'minutes' => (int) Input::num('minutes', 1, 1440),
            'words' => (int) (Input::num('words', 0, 10000, false) ?? 0), 'skill' => in_array($skill, config('site.study_skills'), true) ? $skill : '',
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
        $template = Input::raw('template') === 'chinese' ? 'chinese' : 'generic';
        $name = Input::str('name', 60, $template === 'generic');
        $start = Input::month('start', true, 'Choose a start month.');
        $id = Languages::create($template, $name, $start, (int) Input::num('daily_min', 5, 600));

        return $this->done('Language added with its 36-month timeline.', route('site.goals', ['l' => $id]).'#learn');
    }

    public function updateLanguage()
    {
        $start = Input::month('start', true, 'Choose a start month.');
        Owner::table('languages')->where('id', Input::id())->update(['name' => Input::str('name', 60, true), 'start' => $start, 'daily_min' => (int) Input::num('daily_min', 5, 600)]);

        return $this->done('Saved.');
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
