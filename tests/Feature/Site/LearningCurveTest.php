<?php

namespace Tests\Feature\Site;

use App\Services\Site\Languages;
use Tests\SiteTestCase;

/** Learn anything on your own learning curve: length, unit, stages, monthly tasks. */
class LearningCurveTest extends SiteTestCase
{
    private function python(): array
    {
        foreach (Languages::all() as $l) {
            if ($l['name'] === 'Python') {
                return $l;
            }
        }
        $this->fail('Python not found');
    }

    public function test_own_plan_and_its_curve(): void
    {
        $this->signIn();
        $this->assertTrue($this->refused('goals.language.store', ['template' => 'own', 'name' => '', 'start' => '2027-01', 'months' => '6', 'daily_min' => '30']), 'your own plan needs a name');
        $this->assertSame('Added with a 6-month learning curve. Change its stages any time under “Learning curve”.',
            $this->act('goals.language.store', ['template' => 'own', 'name' => 'Python', 'start' => '2027-01', 'months' => '6', 'unit' => 'chapters', 'daily_min' => '30'])[0]);
        $py = $this->python();
        $id = (int) $py['id'];
        $this->assertSame([6, 'chapters'], [(int) $py['months'], $py['unit']]);
        $stages = Languages::stages($id);
        $this->assertSame([[1, 2, 'Basics'], [3, 4, 'Practice'], [5, 6, 'Confident']], array_map(fn ($s) => [(int) $s['from_m'], (int) $s['to_m'], $s['name']], $stages), 'a simple three-stage curve to start from');
        $this->assertSame(6, (int) $this->val('SELECT COUNT(*) FROM lang_tasks WHERE lang_id = ?', [$id]), 'one task a month to start with');

        $this->get(route('site.goals', ['l' => $id]))->assertOk()->assertSee('Learning curve')->assertSee('month 1 of 6')
            ->assertSee('Target (chapters)')->assertSee('Chapters done')->assertSee('grid-template-columns:repeat(6,1fr)', false);

        // Shape the curve.
        $first = (int) $stages[0]['id'];
        $this->act('goals.stage.update', ['id' => (string) $first, 'name' => 'Syntax', 'from_m' => '1', 'to_m' => '3', 'target' => '8', 'exam' => 'Mini project', 'goal' => 'Write small scripts']);
        $s = Languages::stages($id)[0];
        $this->assertSame(['Syntax', 3, 8, 'Mini project', 'Write small scripts'], [$s['name'], (int) $s['to_m'], (int) $s['words'], $s['exam'], $s['goal']]);
        $this->assertTrue($this->refused('goals.stage.update', ['id' => (string) $first, 'name' => 'X', 'from_m' => '4', 'to_m' => '2']), 'a stage can’t end before it starts');
        $this->assertTrue($this->refused('goals.stage.store', ['lang_id' => (string) $id, 'name' => 'Too far', 'from_m' => '5', 'to_m' => '9']), 'stages stay inside the timeline');
        $this->act('goals.stage.store', ['lang_id' => (string) $id, 'name' => 'Django', 'from_m' => '6', 'to_m' => '6', 'target' => '', 'exam' => '', 'goal' => '']);
        $this->assertCount(4, Languages::stages($id));
        $this->act('goals.stage.delete', ['id' => (string) Languages::stages($id)[1]['id']]);
        $this->assertSame(['Syntax', 'Confident', 'Django'], array_column(Languages::stages($id), 'name'), 'stages are removed and listed by their months');
        $this->get(route('site.goals', ['l' => $id]))->assertSee('Mini project')->assertSee('8 chapters');

        // Monthly tasks: one month, or every month of a stage.
        $this->assertSame('Task added.', $this->act('goals.lang-task.store', ['lang_id' => (string) $id, 'm' => '2', 'text' => 'Read chapter 2', 'scope' => 'month'])[0]);
        $this->assertSame('Task added to 3 months.', $this->act('goals.lang-task.store', ['lang_id' => (string) $id, 'm' => '2', 'text' => 'Solve 10 exercises', 'scope' => 'stage'])[0]);
        $this->assertSame(3, (int) $this->val("SELECT COUNT(*) FROM lang_tasks WHERE lang_id = ? AND text = 'Solve 10 exercises'", [$id]));
        $task = (string) $this->val("SELECT id FROM lang_tasks WHERE lang_id = ? AND text = 'Read chapter 2'", [$id]);
        $this->act('goals.lang-task.update', ['id' => $task, 'text' => 'Read chapters 2 and 3']);
        $this->assertSame('Read chapters 2 and 3', $this->val('SELECT text FROM lang_tasks WHERE id = ?', [$task]));
        $this->act('goals.lang-task.delete', ['id' => $task]);
        $this->assertSame(0, (int) $this->val('SELECT COUNT(*) FROM lang_tasks WHERE id = ?', [$task]));
        $this->assertTrue($this->refused('goals.lang-task.store', ['lang_id' => (string) $id, 'm' => '7', 'text' => 'x']), 'no tasks after the last month');

        // A shorter timeline drops the months after it.
        $this->act('goals.language.update', ['id' => (string) $id, 'name' => 'Python', 'start' => '2027-01', 'months' => '4', 'daily_min' => '30', 'unit' => 'chapters']);
        $this->assertSame(0, (int) $this->val('SELECT COUNT(*) FROM lang_tasks WHERE lang_id = ? AND m > 4', [$id]));
        // before: Syntax 1–3, Confident 5–6, Django 6–6; the two that start after month 4 go
        $this->assertSame([[1, 3]], array_map(fn ($s) => [(int) $s['from_m'], (int) $s['to_m']], Languages::stages($id)), 'stages after the new end are removed');
        $this->act('goals.stage.store', ['lang_id' => (string) $id, 'name' => 'Build', 'from_m' => '4', 'to_m' => '4']);
        $this->act('goals.language.update', ['id' => (string) $id, 'name' => 'Python', 'start' => '2027-01', 'months' => '2', 'daily_min' => '30', 'unit' => 'chapters']);
        $this->assertSame([[1, 2]], array_map(fn ($s) => [(int) $s['from_m'], (int) $s['to_m']], Languages::stages($id)), 'and a stage running past it is cut at the end');
        $this->assertSame(2, Languages::months($this->python()));
    }

    public function test_courses_still_work_and_curves_are_private(): void
    {
        $this->signIn();
        $this->act('goals.language.store', ['template' => 'generic', 'name' => 'German', 'start' => '2027-01', 'months' => '6', 'daily_min' => '15']);
        $de = collect(Languages::all())->firstWhere('name', 'German');
        $this->assertSame([36, 'words', 4], [(int) $de['months'], $de['unit'], count(Languages::stages((int) $de['id']))], 'a language course is 36 months in words');
        $stage = (string) Languages::stages((int) $de['id'])[0]['id'];

        $this->signIn('other@example.com');
        $this->assertTrue($this->refused('goals.stage.update', ['id' => $stage, 'name' => 'hacked', 'from_m' => '1', 'to_m' => '2']));
        $this->assertTrue($this->refused('goals.stage.store', ['lang_id' => (string) $de['id'], 'name' => 'x', 'from_m' => '1', 'to_m' => '1']));
        $this->assertTrue($this->refused('goals.lang-task.store', ['lang_id' => (string) $de['id'], 'm' => '1', 'text' => 'x']));
        $this->act('goals.stage.delete', ['id' => $stage]);
        $this->assertSame('A1 Beginner', $this->val('SELECT name FROM lang_stages WHERE id = ?', [$stage]), 'someone else’s curve is untouched');
    }
}
