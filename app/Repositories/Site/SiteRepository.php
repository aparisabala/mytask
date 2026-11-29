<?php

declare(strict_types=1);

namespace App\Repositories\Site;

use App\Repositories\BaseRepository;
use App\Services\Site\Settings;
use App\Traits\BaseTrait;
use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Base for the site app's generated repositories (app/Repositories/Site/**).
 *
 * The site pages are rendered on the server, so after a PX call saves something the page is opened again to
 * show the new figures: saved() returns the PX success envelope with no redirect (PX reloads the same page)
 * and also flashes the message, so the reloaded page shows it as a toast.
 *
 * Site actions are not written to system_trackings: that log is for the admin panel, and a site request
 * carries the user's own money figures and passwords.
 */
abstract class SiteRepository extends BaseRepository
{
    use BaseTrait;

    /**
     * A line from the form's language file. $request->lang is the key the controller set (for example
     * "site.settings.plan.form.update"), mapped to its file in config/pxcommands.php → language.
     * Unlike pxLang(), it fills in :placeholders and picks the plural form when $count is given.
     *
     * @param array<string, string|int|float> $replace
     */
    protected function text(Request $request, string $key, array $replace = [], ?int $count = null): string
    {
        $file = (string) (config('pxcommands.language')[(string) ($request?->lang ?? '')] ?? '');
        $line = $file.'.'.$key;

        return $count === null ? (string) __($line, $replace) : trans_choice($line, $count, $replace);
    }

    /**
     * Success: show $message after the page reloads. $redirect is a path under baseurl to open instead of
     * the page the form is on (with no #hash: opening the same address plus a hash would not reload it).
     */
    protected function saved(string $message, ?string $redirect = null): JsonResponse
    {
        Settings::flush(); // anything read after this (the reloaded page) sees the saved values
        if ($message !== '') { // ticking a task needs no message
            session()->flash('flash', [$message, 'ok']);
        }

        return $this->response(['type' => 'success', 'data' => ['extraData' => ['inflate' => e($message), 'redirect' => $redirect ?? $this->pagePath()]]]);
    }

    /**
     * The page the call came from, as a path under baseurl ("settings", "debts?y=2"). PX opens baseurl + this
     * after a save. Reloading "the same URL" instead would only jump to its #tab on tabbed pages.
     * Anything that isn't a page of this site goes to Home.
     */
    protected function pagePath(): string
    {
        $root = rtrim(url('/'), '/').'/';
        $previous = (string) url()->previous();
        $path = str_starts_with($previous, $root) ? substr($previous, strlen($root)) : '';
        $path = (string) strtok($path, '#');

        return ($path === '' || str_starts_with($path, 'site/')) ? 'home' : $path;
    }

    /**
     * A text field of the validated input; '' when it was left empty (empty fields arrive as null).
     *
     * @param array<string, mixed> $in
     */
    protected function str(array $in, string $key): string
    {
        return trim((string) ($in[$key] ?? ''));
    }

    /**
     * A number field of the validated input, or null when it was left empty.
     *
     * @param array<string, mixed> $in
     */
    protected function num(array $in, string $key): ?float
    {
        $value = $in[$key] ?? null;

        return ($value === null || $value === '') ? null : (float) $value;
    }

    /** Nothing was saved: PX shows $message in an alert and the page stays as it is. */
    protected function refused(string $message): JsonResponse
    {
        return $this->response(['type' => 'noUpdate', 'title' => e($message)]);
    }

    /** A field-level problem found after validation, shown next to that field (its #<field>_error). */
    protected function fieldError(string $field, string $message): JsonResponse
    {
        return $this->response(['type' => 'validation', 'errors' => [$field => [e($message)]]]);
    }

    /**
     * Runs $work in a database transaction. A failure is rolled back, logged in system_errors under $name,
     * and answered with the generic server error. Problems the person can fix (UserError) are passed on, so
     * the exception handler can show their message.
     *
     * @param Closure(): JsonResponse $work
     */
    protected function transaction(string $name, Closure $work): JsonResponse
    {
        DB::beginTransaction();
        try {
            $response = $work();
            DB::commit();

            return $response;
        } catch (\App\Exceptions\Site\UserError $e) {
            DB::rollBack();
            throw $e;
        } catch (Throwable $e) {
            DB::rollBack();
            report($e);
            $this->saveError($this->getSystemError(['name' => $name]), $e);

            return $this->response(['type' => 'wrong', 'lang' => 'server_wrong']);
        }
    }
}
