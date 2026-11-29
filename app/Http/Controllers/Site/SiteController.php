<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;

/** Base for the site app's controllers. */
abstract class SiteController extends Controller
{
    /**
     * Opens the page a classic form came from (sign in, sign up, or a request refused without PX), with a message
     * at the top. $to overrides where to go.
     */
    public static function backWith(string $message, string $kind = 'ok', ?string $to = null): RedirectResponse
    {
        if ($message !== '') {
            session()->flash('flash', [$message, $kind]);
        }

        return redirect()->to($to ?? self::backUrl(), 303);
    }

    /** The page a form came from (its "back" field), as long as it's a page of this app. */
    public static function backUrl(): string
    {
        $back = (string) request()->post('back', '');
        $root = url('/');
        $rest = substr($back, strlen($root));
        if (str_starts_with($back, $root) && ($rest === '' || $rest[0] === '/' || $rest[0] === '?')) {
            return $back;
        }

        return route('site.home');
    }
}
