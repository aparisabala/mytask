<?php

declare(strict_types=1);

namespace App\Services\Site;

use App\Models\Setting;

/**
 * The signed-in user's key/value settings (App\Models\Setting), read once per request and cached.
 * Most code reads them through the setting() / set_setting() helpers in app/Functions/SiteHelper.php.
 */
class Settings
{
    /** @var array<string, string>|null */
    private static ?array $cache = null;

    /** @return array<string, string> every setting of the current owner, key => value */
    public static function all(bool $fresh = false): array
    {
        if (self::$cache === null || $fresh) {
            self::$cache = Setting::owned()->pluck('v', 'k')->all();
        }

        return self::$cache;
    }

    public static function get(string $k, mixed $default = null): mixed
    {
        return self::all()[$k] ?? $default;
    }

    public static function set(string $k, string $v): void
    {
        Setting::put($k, $v);
        self::all(true);
    }

    /** Forget the cached values (the next read goes to the database). */
    public static function flush(): void
    {
        self::$cache = null;
    }
}
