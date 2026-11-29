<?php

namespace Tests\Feature\Site;

use App\Services\Site\Languages;
use Tests\SiteTestCase;

class LanguagesTest extends SiteTestCase
{
    public function test_languages(): void
    {
        $this->signIn();
        $this->samplePlan(); // the Chinese course
        $zh = Languages::all()[0] ?? null;
        $this->assertTrue($zh && $zh['name'] === 'Chinese (Mandarin)' && $zh['start'] === '2027-01' && count(Languages::all()) === 1, 'Chinese added once, on the plan timeline');
        $st = Languages::stages((int) $zh['id']);
        $this->assertTrue(count($st) === 6 && (int) $st[0]['from_m'] === 1 && (int) end($st)['to_m'] === 36, 'Chinese stages cover 36 months');
        $this->assertSame(36, (int) $this->val('SELECT COUNT(DISTINCT m) FROM lang_tasks WHERE lang_id = ?', [$zh['id']]), 'every month has Chinese tasks');
        $this->assertTrue(Languages::wordTarget($st, 2) === 50 && Languages::wordTarget($st, 6) === 150 && Languages::wordTarget($st, 4) === 100, 'word target rises within a stage');
        $this->assertTrue(Languages::monthOf($zh, '2027-03-15') === 3 && Languages::monthLabel($zh, 13) === 'Jan 2028', 'language months');

        $this->act('goals.study.store', ['lang_id' => (string) $zh['id'], 'd' => today_ymd(), 'minutes' => '25', 'words' => '8', 'skill' => 'Vocabulary', 'note' => '']);
        $this->act('goals.study.store', ['lang_id' => (string) $zh['id'], 'd' => date('Y-m-d', strtotime('-1 day')), 'minutes' => '30', 'words' => '', 'skill' => 'Nope', 'note' => '']);
        $pg = Languages::progress($zh);
        $this->assertTrue($pg['total'] === 55 && $pg['words'] === 8 && $pg['streak'] === 2, 'study log totals and streak');
        $this->assertSame('Nope', $this->val('SELECT skill FROM study_log WHERE minutes = 30'), 'the kind of study is free text');

        $added = $this->pxJson('goals.language.store', ['template' => 'generic', 'name' => 'Arabic', 'start' => '2027-06', 'daily_min' => '15']);
        $ar = Languages::all()[1];
        $this->assertSame('goals?l='.$ar['id'], $added['data']['extraData']['redirect'] ?? null, 'the new item opens');
        $this->assertTrue($ar['name'] === 'Arabic' && count(Languages::stages((int) $ar['id'])) === 4 && (int) $this->val('SELECT COUNT(*) FROM lang_tasks WHERE lang_id = ?', [$ar['id']]) === 108, 'another language gets the general timeline');
        $this->assertSame('none', Languages::status($ar)[0], 'a language not started yet has no verdict');
        $this->assertTrue($this->refused('goals.language.store', ['template' => 'generic', 'name' => '', 'start' => '2027-06', 'daily_min' => '15']), 'a general course needs a name');
        $this->act('goals.language.delete', ['id' => (string) $ar['id']]);
        $this->assertTrue(count(Languages::all()) === 1 && (int) $this->val('SELECT COUNT(*) FROM lang_tasks WHERE lang_id = ?', [$ar['id']]) === 0, 'deleting a language removes its tasks and log');
    }

    public function test_jobs(): void
    {
        $this->signIn();
        $this->assertSame('Application added.', $this->act('goals.job.store', ['d' => '2027-01-04', 'company' => 'Acme', 'role' => 'Dev', 'channel' => 'LinkedIn', 'status' => 'bogus', 'rate' => '', 'next_step' => ''])[0]);
        $this->assertSame('applied', $this->val("SELECT status FROM job_applications WHERE company = 'Acme'"), 'unknown status on add falls back to applied');
        $id = (string) $this->val("SELECT id FROM job_applications WHERE company = 'Acme'");
        $this->act('goals.job.status', ['id' => $id, 'status' => 'interview']);
        $this->assertSame('interview', $this->val('SELECT status FROM job_applications WHERE id = ?', [$id]));
        $this->assertTrue($this->refused('goals.job.status', ['id' => $id, 'status' => 'nope']), 'unknown status rejected');
    }
}
