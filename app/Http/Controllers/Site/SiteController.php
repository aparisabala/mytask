<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;

/** Base for the site app's controllers. */
abstract class SiteController extends Controller
{
    /**
     * Every form posts back to where it came from: show the message (if any) at the top, and open that page again.
     * $to overrides where to go (e.g. a language that was just added).
     */
    protected function done(string $message = '', ?string $to = null): RedirectResponse
    {
        return self::backWith($message, 'ok', $to);
    }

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
