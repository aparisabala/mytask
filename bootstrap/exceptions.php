<?php

use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Support\Arr;
use Illuminate\Auth\AuthenticationException;
use Symfony\Component\HttpKernel\Exception\MethodNotAllowedHttpException;

return function (Exceptions $exceptions) {

    /* ---- site app (routes named site.*): form problems reopen the page with a message ---- */
    $isSite = fn ($request) => str_starts_with((string) $request->route()?->getName(), 'site.');
    // A PX call (jQuery ajax) gets the PX "noUpdate" envelope, which PX shows in an alert; a plain form post
    // opens the page it came from again with the message on top.
    $refuse = function ($request, string $message) {
        if ($request->ajax() || $request->expectsJson()) {
            return response()->json(['success' => false, 'noUpdate' => true, 'title' => '<span class="required fs-14">'.e($message).'</span>', 'content' => '']);
        }

        return \App\Http\Controllers\Site\SiteController::backWith($message, 'err');
    };

    // Something the person entered can't be saved: say why.
    $exceptions->render(function (\App\Exceptions\Site\UserError $e, $request) use ($isSite, $refuse) {
        if ($isSite($request) && $request->isMethod('post')) {
            return $refuse($request, $e->getMessage());
        }
    });
    // A form that broke a database rule (for example a value out of range).
    $exceptions->render(function (\Illuminate\Database\QueryException $e, $request) use ($isSite, $refuse) {
        if ($isSite($request) && $request->isMethod('post') && $request->user('web')) {
            report($e);
            return $refuse($request, 'Could not save that. Please check the values and try again.');
        }
    });
    // A form left open so long that its CSRF token (or the sign-in) expired.
    $exceptions->render(function (\Symfony\Component\HttpKernel\Exception\HttpException $e, $request) use ($isSite, $refuse) {
        if ($e->getStatusCode() === 419 && $isSite($request)) {
            // a plain post reopens the page (with a new token); a PX call stays on the stale page
            $ajax = $request->ajax() || $request->expectsJson();
            return $refuse($request, $ajax ? 'The form expired. Please reload the page and try again.' : 'The form expired. Please try again.');
        }
    });

    $exceptions->render(function (Throwable $exception, $request) {

        if ($exception instanceof MethodNotAllowedHttpException) {
            return Response::json(['route_error' => 'No direct access'],405);
        }
        if ($exception instanceof AuthenticationException) {
            if ($request->expectsJson()) {
                return response()->json(['error' => 'Unauthenticated.'], 401);
            }
            $guard = Arr::get($exception->guards(), 0);
            if (in_array($guard, [])) {
                return response()->json(['error' => 'Unauthenticated.', 'status' => 401], 401);
            } else {
                $login = 'site.login';
                switch ($guard) {
                    //vpx_guard_redirections
        case 'admin':
    $login = 'admin.login.index';
    break;
                    default:
                        break;
                }
                return redirect()->guest(route($login));
            }
        }

        if ($exception->getCode() >= 500 && !$request->is('api/*')) {
            return response()->view('errors.exception', [
                'exception' => $exception
            ], 500);
        }


    });
    $exceptions->report(function (Throwable $e) {
        // Example: Sentry::captureException($e);
    });
};
