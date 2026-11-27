<?php

namespace App\Http\Controllers\Site\Actions;

use App\Http\Controllers\Site\SiteController;
use App\Services\Site\Install;
use App\Support\Site\Input;
use App\Support\Site\Owner;
use App\Support\Site\SiteDb as DB;

/** Plan: tick, add, edit and delete tasks; monthly review; restore the original tasks. */
class PlanActions extends SiteController
{
    public function toggleTask()
    {
        $done = Input::has('done') ? 1 : 0;
        DB::update('UPDATE tasks SET done = ?, done_at = CASE WHEN ? = 1 THEN ? ELSE NULL END WHERE user_id = ? AND id = ?', [$done, $done, date('c'), uid(), Input::id()]);

        return $this->done();
    }

    public function addTask()
    {
        $m = (int) Input::num('m', 1, 36);
        $sort = (int) DB::scalar('SELECT COALESCE(MAX(sort), -1) + 1 FROM tasks WHERE user_id = ? AND m = ?', [uid(), $m]);
        Owner::insert('tasks', ['m' => $m, 'sort' => $sort, 'text' => Input::str('text', 300, true)]);

        return $this->done('Task added.');
    }

    public function editTask()
    {
        Owner::table('tasks')->where('id', Input::id())->update(['text' => Input::str('text', 300, true)]);

        return $this->done('Task updated.');
    }

    public function deleteTask()
    {
        Owner::table('tasks')->where('id', Input::id())->delete();

        return $this->done('Task deleted.');
    }

    public function saveReview()
    {
        $m = (int) Input::num('m', 1, 36);
        $mood = Input::num('mood', 1, 5, false);
        DB::insert('INSERT INTO reviews(user_id, m, note, mood, updated_at) VALUES (?, ?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE note = VALUES(note), mood = VALUES(mood), updated_at = VALUES(updated_at)',
            [uid(), $m, Input::str('note', 4000), $mood === null ? null : (int) $mood, date('c')]);

        return $this->done('Review saved.');
    }

    public function resetTasks()
    {
        DB::transaction(function () {
            Owner::table('tasks')->delete();
            Install::seedTasks(Install::seedData());
        });

        return $this->done('All tasks restored to the original plan. Ticks were cleared.');
    }
}
