<?php

namespace Tests\Feature\Site;

use App\Exceptions\Site\UserError;
use App\Models\User;
use App\Services\Site\Users;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;
use Tests\SiteTestCase;

/** Landing page, sign up, log in, lockout, password change. */
class AuthTest extends SiteTestCase
{
    private function throws(callable $f): bool
    {
        try {
            $f();
        } catch (UserError) {
            return true;
        }

        return false;
    }

    public function test_accounts_and_lockout(): void
    {
        $this->assertSame(0, Users::count(), 'no users at first');
        $u = Users::create('Paris', 'Me@Example.com', 'correct horse');
        $this->assertTrue(Users::count() === 1 && $u->email === 'me@example.com' && $u->password !== 'correct horse' && Hash::check('correct horse', $u->password), 'account created, email lowercased, password hashed');
        $this->assertTrue($this->throws(fn () => Users::create('A', 'a@example.com', 'short')), 'short password rejected');
        $this->assertTrue($this->throws(fn () => Users::create('A', 'not-an-email', 'long enough pw')), 'bad email rejected');
        $this->assertTrue($this->throws(fn () => Users::create('B', 'me@example.com', 'long enough pw')), 'duplicate email rejected');
        $this->assertSame($u->id, Users::attempt('ME@example.com', 'correct horse', '10.0.0.1')->id, 'right password signs in (any email case)');
        $this->assertTrue($this->throws(fn () => Users::attempt('me@example.com', 'wrong', '10.0.0.1')), 'wrong password refused');
        $this->assertTrue($this->throws(fn () => Users::attempt('nobody@example.com', 'correct horse', '10.0.0.1')), 'unknown email refused the same way');
        for ($i = 0; $i < 3; $i++) {
            $this->throws(fn () => Users::attempt('me@example.com', 'wrong', '10.0.0.1'));
        }
        $this->assertTrue(Users::lockedMinutes('10.0.0.1') > 0 && $this->throws(fn () => Users::attempt('me@example.com', 'correct horse', '10.0.0.1')), 'locked after 5 wrong tries');
        $this->assertSame($u->id, Users::attempt('me@example.com', 'correct horse', '10.0.0.2')->id, 'lock is per address');
    }

    public function test_landing_page(): void
    {
        $this->get(url('/'))->assertOk()->assertSee('Log in')->assertSee('Sign up')
            ->assertSee(route('site.login'))->assertSee(route('site.register'));
        $this->signIn();
        $this->get(url('/'))->assertRedirect(route('site.home'));
        $this->get(route('site.login'))->assertRedirect(route('site.home'));
    }

    public function test_sign_up_and_log_in(): void
    {
        $this->get(route('site.home'))->assertRedirect(route('site.login'));
        $this->get(route('site.register'))->assertOk()->assertSee('Create your account');
        $this->post(route('site.register.store'), ['name' => 'Paris', 'email' => 'me@example.com', 'password' => 'correct horse', 'password2' => 'different one'])
            ->assertRedirect(route('site.register'));
        $this->assertSame(0, Users::count(), 'mismatched passwords create nothing');
        $this->post(route('site.register.store'), ['name' => 'Paris', 'email' => 'me@example.com', 'password' => 'correct horse', 'password2' => 'correct horse'])
            ->assertRedirect(route('site.home'));
        $this->assertAuthenticated('web');
        $this->assertNotNull(User::first()->last_login_at, 'sign-in time recorded');
        $this->get(route('site.home'))->assertOk()->assertSee('Anchor Plan');
        $this->post(route('site.register.store'), ['name' => 'Again', 'email' => 'me@example.com', 'password' => 'correct horse', 'password2' => 'correct horse'])
            ->assertRedirect(route('site.home'));
        $this->post(route('site.logout'))->assertRedirect(url('/'));
        $this->assertGuest('web');

        $this->get(route('site.login'))->assertSee('Log in');
        $this->post(route('site.login.store'), ['email' => 'me@example.com', 'password' => 'wrong'])->assertRedirect(route('site.login'));
        $this->get(route('site.login'))->assertSee('Email or password is wrong.');
        $this->assertGuest('web');
        $this->post(route('site.register.store'), ['name' => 'Other', 'email' => 'me@example.com', 'password' => 'correct horse', 'password2' => 'correct horse'])
            ->assertRedirect(route('site.register'));
        $this->get(route('site.register'))->assertSee('There is already an account with that email.');
        $this->post(route('site.login.store'), ['email' => 'ME@example.com', 'password' => 'correct horse'])->assertRedirect(route('site.home'));
        $this->assertAuthenticated('web');
    }

    public function test_password_change(): void
    {
        $user = $this->signIn('me@example.com');
        $this->assertTrue($this->refused('settings.password.update', ['current' => 'wrong', 'new' => 'new password 1', 'new2' => 'new password 1']), 'password change needs the current password');
        $this->assertSame('Password changed.', $this->act('settings.password.update', ['current' => 'tester password', 'new' => 'new password 1', 'new2' => 'new password 1'])[0]);
        $this->assertSame($user->id, Users::attempt('me@example.com', 'new password 1', '10.0.0.3')->id, 'password changed');
        $this->act('settings.password.update', ['current' => 'new password 1', 'new' => ' spaced pass ', 'new2' => ' spaced pass ']);
        $this->assertSame($user->id, Users::attempt('me@example.com', ' spaced pass ', '10.0.0.3')->id, 'passwords are kept exactly as typed');
    }

    public function test_expired_form(): void
    {
        // Laravel skips the CSRF check while testing; this is what the person sees when it fails (status 419).
        $this->signIn();
        Route::post('test-expired', fn () => abort(419))->middleware('web')->name('site.test_expired');
        $this->post('test-expired', ['back' => route('site.money')])->assertRedirect(route('site.money'));
        $this->assertSame(['The form expired. Please try again.', 'err'], session('flash'));
    }

    /** After a save PX opens the page the form was on (without its #tab), and only ever a page of this app. */
    public function test_after_saving_the_same_page_opens(): void
    {
        $this->signIn();
        $redirect = fn (string $from): mixed => $this->pxJson('plan.task.store', ['m' => '1', 'text' => 'x'], ['Referer' => $from])['data']['extraData']['redirect'] ?? null;
        $this->assertSame('goals?m=1', $redirect(route('site.goals', ['m' => 1]).'#plan'));
        $this->assertSame('home', $redirect('https://evil.example/'));
        $this->assertSame('home', $redirect(url('/').'.evil.example/'));
    }
}
