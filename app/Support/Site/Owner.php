<?php

namespace App\Support\Site;

use App\Services\Site\Settings;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\Auth;
use RuntimeException;

/**
 * Whose data the site app is reading and writing. Every site table (except the shared plan template:
 * phases, months) has a user_id column, and every query filters on Owner::id().
 *
 * In a web request that is the signed-in user. Console commands and tests act for one user at a time
 * with Owner::as($userId, fn () => ...).
 */
class Owner
{
    private static ?int $id = null;

    public static function id(): int
    {
        $id = self::$id ?? Auth::guard('web')->id();
        if (! $id) {
            throw new RuntimeException('No signed-in user to read or save data for.');
        }

        return (int) $id;
    }

    /** Runs $fn acting for user $id, then goes back to whoever it was before. */
    public static function as(int $id, callable $fn): mixed
    {
        $prev = self::$id;
        self::$id = $id;
        Settings::flush();
        try {
            return $fn();
        } finally {
            self::$id = $prev;
            Settings::flush();
        }
    }

    /** A query on one of this user's tables: SiteDb::table($t) limited to their rows. */
    public static function table(string $table): Builder
    {
        return SiteDb::table($table)->where($table.'.user_id', self::id());
    }

    /** Inserts a row for this user. */
    public static function insert(string $table, array $row): bool
    {
        return SiteDb::table($table)->insert(['user_id' => self::id()] + $row);
    }

    /** Inserts a row for this user and returns its id. */
    public static function insertGetId(string $table, array $row): int
    {
        return (int) SiteDb::table($table)->insertGetId(['user_id' => self::id()] + $row);
    }

    /** Whether this user has a row with this id in $table. */
    public static function owns(string $table, int $id): bool
    {
        return self::table($table)->where('id', $id)->exists();
    }
}
