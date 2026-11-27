<?php

namespace App\Services\Site;

use App\Support\Site\Owner;
use App\Support\Site\SiteDb as DB;

/** The signed-in user's key/value settings (the settings table), read once per request. */
class Settings
{
    private static ?array $cache = null;

    public static function all(bool $fresh = false): array
    {
        if (self::$cache === null || $fresh) {
            self::$cache = Owner::table('settings')->pluck('v', 'k')->all();
        }

        return self::$cache;
    }

    public static function get(string $k, $default = null)
    {
        return self::all()[$k] ?? $default;
    }

    public static function set(string $k, string $v): void
    {
        DB::statement('INSERT INTO settings(user_id, k, v) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE v = VALUES(v)', [Owner::id(), $k, $v]);
        self::all(true);
    }

    /** Forget the cached values (the next read goes to the database). */
    public static function flush(): void
    {
        self::$cache = null;
    }
}
