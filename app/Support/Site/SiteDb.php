<?php

namespace App\Support\Site;

use Illuminate\Support\Facades\DB;

/**
 * Database access for the site app: the app's normal connection, except that rows come back as plain arrays
 * (['id' => 1, ...]), which the site services and views are written for. The admin panel's queries are not
 * affected: rows are arrays only while a SiteDb call is running (see SiteServiceProvider).
 *
 * Site code imports it as `use App\Support\Site\SiteDb as DB;` and uses it like the DB facade:
 * DB::select(), DB::selectOne(), DB::scalar(), DB::insert(), DB::table(), DB::transaction(), ...
 *
 * @mixin \Illuminate\Database\Connection
 */
class SiteDb
{
    private static int $depth = 0;

    /** True while a site query (or a site transaction) is running. */
    public static function active(): bool
    {
        return self::$depth > 0;
    }

    public static function __callStatic(string $method, array $args): mixed
    {
        self::$depth++;
        try {
            return DB::connection()->$method(...$args);
        } finally {
            self::$depth--;
        }
    }
}
