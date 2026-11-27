<?php

namespace App\Http\Controllers\Site;

/** The public front page, with Log in and Sign up. Signed-in people go straight to their plan. */
class LandingController extends SiteController
{
    public function index()
    {
        if (auth('web')->check()) {
            return redirect()->route('site.home');
        }

        return view('site.landing');
    }
}
