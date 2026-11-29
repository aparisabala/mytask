<?php

declare(strict_types=1);

namespace App\Support\Site;

use Illuminate\Support\Str;

/**
 * Names for the site's PX forms (<x-site::form call="money.entry.store">).
 *
 * A call "money.entry.store" is posted to baseurl + "site/money/entry/store" (route site.money.entry.store) by
 * public/js/site/money/calls/*.js, which finds its forms by the class "frm-money-entry-store". PX works on one
 * form id at a time and a page can show the same form many times (a delete button on every row), so every form
 * also gets an id of its own.
 */
final class PxForm
{
    /** How many forms of each call this request has drawn so far. */
    private static array $count = [];

    /** The class the call's JS file looks for. */
    public static function cssClass(string $call): string
    {
        return 'frm-'.str_replace('.', '-', $call);
    }

    /** A new id for one form of this call, unique on the page: frmMoneyEntryStore, frmMoneyEntryStore2, ... */
    public static function id(string $call): string
    {
        $n = self::$count[$call] = (self::$count[$call] ?? 0) + 1;

        return 'frm'.Str::studly(str_replace('.', '-', $call)).($n > 1 ? (string) $n : '');
    }
}
