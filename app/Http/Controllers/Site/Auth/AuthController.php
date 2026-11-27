<?php

namespace App\Http\Controllers\Site\Auth;

use App\Exceptions\Site\UserError;
use App\Http\Controllers\Site\SiteController;
use App\Models\User;
use App\Services\Site\Users;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/** Log in, sign up and log out for the site app (the "web" guard; the admin panel has its own). */
class AuthController extends SiteController
{
    public function showLogin()
    {
        return $this->form('login');
    }

    public function showRegister()
    {
        return $this->form('register');
    }

    private function form(string $mode)
    {
        $f = session('flash');

        return view('site.auth', ['mode' => $mode, 'error' => $f && $f[1] === 'err' ? $f[0] : null, 'email' => old('email', ''), 'name' => old('name', '')]);
    }

    public function login(Request $request)
    {
        try {
            $user = Users::attempt((string) $request->post('email', ''), (string) $request->post('password', ''), $request->ip() ?? 'cli');
        } catch (UserError $e) {
            return $this->failed('site.login', $request, $e);
        }

        return $this->signIn($request, $user);
    }

    public function register(Request $request)
    {
        $password = (string) $request->post('password', '');
        try {
            if ($password !== (string) $request->post('password2', '')) {
                throw new UserError('The two passwords don’t match.');
            }
            $user = Users::create((string) $request->post('name', ''), (string) $request->post('email', ''), $password);
        } catch (UserError $e) {
            return $this->failed('site.register', $request, $e);
        }

        return $this->signIn($request, $user);
    }

    public function logout(Request $request)
    {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        // "/" by address: px/site-builder may take over that route (and its name) to show a built homepage
        return redirect()->to(url('/'), 303);
    }

    private function signIn(Request $request, User $user)
    {
        Auth::guard('web')->login($user);
        $request->session()->regenerate();
        $user->forceFill(['last_login_at' => now()])->save();

        return redirect()->intended(route('site.home'))->setStatusCode(303);
    }

    private function failed(string $route, Request $request, UserError $e)
    {
        return redirect()->route($route)->withInput($request->only('email', 'name'))->with('flash', [$e->getMessage(), 'err']);
    }
}
