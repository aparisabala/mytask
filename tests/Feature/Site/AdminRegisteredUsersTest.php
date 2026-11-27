<?php

namespace Tests\Feature\Site;

use App\Models\AdminUser;
use App\Models\AdminUserRole;
use App\Services\Site\Users;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\SiteTestCase;

/** Admin → Registered users lists everyone who signed up on the site. */
class AdminRegisteredUsersTest extends SiteTestCase
{
    private function admin(): AdminUser
    {
        $role = AdminUserRole::firstOrCreate(['code' => 'SA'], ['name' => 'Super Admin']);
        $admin = new AdminUser;
        $admin->forceFill([
            'uuid' => (string) Str::uuid(), 'name' => 'Admin', 'email' => 'admin@example.test', 'password' => Hash::make('admin password'),
            'admin_user_role_id' => $role->id, 'setup_done' => 'yes', 'admin_type' => 'Super Admin', 'status' => 'Active',
        ])->save();

        return $admin;
    }

    public function test_registered_users_list(): void
    {
        if (! defined('V')) {
            define('V', 'test');
        }
        $this->get(route('admin.site.users.index'))->assertRedirect(route('admin.login.index'));
        $this->signIn('visitor@example.com');
        $this->get(route('admin.site.users.index'))->assertRedirect(route('admin.login.index'));
        auth('web')->logout();

        Users::create('Rahim Uddin', 'rahim@example.com', 'long enough pw');
        Users::create('Karima Begum', 'karima@example.com', 'long enough pw');
        $this->actingAs($this->admin(), 'admin');

        $this->get(route('admin.site.users.index'))->assertOk()
            ->assertSee('Registered Users')->assertSee('rahim@example.com')->assertSee('karima@example.com')->assertSee('visitor@example.com');
        $this->get(route('admin.site.users.index', ['q' => 'karima']))->assertOk()
            ->assertSee('karima@example.com')->assertDontSee('rahim@example.com');
        $this->get(route('admin.site.users.index', ['q' => 'nobody']))->assertOk()->assertSee('No users match that search.');
        $this->get(route('admin.dashboard.index'))->assertOk()->assertSee(route('admin.site.users.index'));
    }

    public function test_registered_users_api(): void
    {
        $this->getJson('/api/v1/admin/site/users')->assertUnauthorized();
        Users::create('Rahim Uddin', 'rahim@example.com', 'long enough pw');
        $token = $this->admin()->createToken('tests', ['*'], now()->addHour())->plainTextToken;
        $this->withToken($token)->getJson('/api/v1/admin/site/users?q=rahim')->assertOk()
            ->assertJsonPath('success', true)->assertJsonPath('data.total', 1)
            ->assertJsonPath('data.users.data.0.email', 'rahim@example.com')
            ->assertJsonMissingPath('data.users.data.0.password');
    }
}
