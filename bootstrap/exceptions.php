<?php

use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Support\Arr;
use Illuminate\Auth\AuthenticationException;
use Symfony\Component\HttpKernel\Exception\MethodNotAllowedHttpException;

return function (Exceptions $exceptions) {

    /* ---- site app (routes named site.*): form problems reopen the page with a message ---- */
    $isSite = fn ($request) => str_starts_with((string) $request->route()?->getName(), 'site.');

    // Something the person entered can't be saved: say why, and open the page they came from again.
    $exceptions->render(function (\App\Exceptions\Site\UserError $e, $request) use ($isSite) {
        if ($isSite($request) && $request->isMethod('post')) {
            return \App\Http\Controllers\Site\SiteController::backWith($e->getMessage(), 'err');
        }
    });
    // A form that broke a database rule (for example a value out of range).
    $exceptions->render(function (\Illuminate\Database\QueryException $e, $request) use ($isSite) {
        if ($isSite($request) && $request->isMethod('post') && $request->user('web')) {
            report($e);
            return \App\Http\Controllers\Site\SiteController::backWith('Could not save that. Please check the values and try again.', 'err');
        }
    });
    // A form left open so long that its CSRF token (or the sign-in) expired.
    $exceptions->render(function (\Symfony\Component\HttpKernel\Exception\HttpException $e, $request) use ($isSite) {
        if ($e->getStatusCode() === 419 && $isSite($request)) {
            return \App\Http\Controllers\Site\SiteController::backWith('The form expired. Please try again.', 'err');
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
