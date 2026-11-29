<?php

namespace Tests\Feature\Site;

use App\Models\User;
use App\Support\Site\PlanSnapshot;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\ParisBalaSeeder;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Hash;
use Tests\SiteTestCase;

/** A fresh seed has no site data; a user's plan saved as a seeder comes back whole. */
class SeederTest extends SiteTestCase
{
    public function test_fresh_seed_has_no_site_users_or_plans(): void
    {
        (new DatabaseSeeder)->run();
        $this->assertSame(0, User::count(), 'no site users');
        foreach (array_keys(PlanSnapshot::TABLES) as $t) {
            $this->assertSame(0, (int) $this->val("SELECT COUNT(*) FROM `$t`"), "$t is empty");
        }
        $this->assertSame(36, (int) $this->val('SELECT COUNT(*) FROM months'), 'the shared plan template is there');
        $this->assertSame(1, (int) $this->val('SELECT COUNT(*) FROM admin_users'), 'and the admin account');
    }

    public function test_paris_bala_seeder_loads(): void
    {
        (new ParisBalaSeeder)->run();
        $u = User::where('email', 'arianbala56@gmail.com')->first();
        $this->assertNotNull($u);
        $this->assertSame(97, (int) $this->val('SELECT COUNT(*) FROM tasks WHERE user_id = ?', [$u->id]));
        $this->assertGreaterThan(0, (int) $this->val('SELECT COUNT(*) FROM lang_stages s JOIN languages l ON l.id = s.lang_id WHERE l.user_id = ?', [$u->id]), 'stages linked to the new language');
        (new ParisBalaSeeder)->run();
        $this->assertSame(1, User::where('email', 'arianbala56@gmail.com')->count(), 'running it again replaces, not duplicates');
        $this->assertSame(97, (int) $this->val('SELECT COUNT(*) FROM tasks WHERE user_id = ?', [$u->id]));
    }

    public function test_save_and_load_a_plan(): void
    {
        $this->signIn('save@example.com', 'Saver');
        $this->act('money.account.store', ['name' => 'Cash', 'kind' => 'cash', 'amount' => '1000', 'd' => '2027-01-01']);
        $this->act('debts.loan.store', ['lender' => 'Uncle', 'principal' => '5000', 'rate' => '2', 'opened' => '2027-01-02', 'account_id' => (string) $this->val("SELECT id FROM accounts WHERE name = 'Cash'")]);
        $this->act('money.payment.store', ['title' => 'Uncle', 'amount' => '500', 'due' => '2027-02-01', 'repeat_kind' => 'monthly', 'remind_days' => '5', 'loan_id' => (string) $this->val("SELECT id FROM loans WHERE lender = 'Uncle'")]);
        $this->act('settings.category.store', ['kind' => 'expense', 'name' => 'Pet food']);
        $user = User::where('email', 'save@example.com')->first();
        $before = PlanSnapshot::export($user);

        // Written as a seeder file, then loaded into a database where other people already have data.
        $dir = sys_get_temp_dir();
        Artisan::call('site:make-seeder', ['email' => 'save@example.com', 'class' => 'SaverTestSeeder', '--path' => $dir]);
        require_once "$dir/SaverTestSeeder.php";
        $user->delete();
        $this->signIn('someone@example.com'); // ids 1.. are taken by this person now
        (new \Database\Seeders\SaverTestSeeder)->run();
        @unlink("$dir/SaverTestSeeder.php");

        $back = User::where('email', 'save@example.com')->first();
        $this->assertTrue(Hash::check('tester password', $back->password), 'same password');
        $after = PlanSnapshot::export($back);
        foreach (array_keys(PlanSnapshot::TABLES) as $t) {
            $this->assertCount(count($before['tables'][$t]), $after['tables'][$t], "$t: same number of rows");
        }
        $this->assertSame($back->id, (int) $this->val("SELECT a.user_id FROM loans l JOIN accounts a ON a.id = l.account_id WHERE l.lender = 'Uncle' AND l.user_id = ?", [$back->id]), 'the loan points at the restored account');
        $this->assertSame(1, (int) $this->val('SELECT COUNT(*) FROM payments p JOIN loans l ON l.id = p.loan_id WHERE p.user_id = ?', [$back->id]), 'the payment points at the restored loan');
        $this->assertStringContainsString('Pet food', (string) $this->val("SELECT v FROM settings WHERE user_id = ? AND k = 'custom_expense_categories'", [$back->id]));
        $this->assertGreaterThan(0, (int) $this->val('SELECT COUNT(*) FROM settings WHERE user_id = ?', [User::where('email', 'someone@example.com')->value('id')]), 'the other person’s plan is untouched');
    }
}
