<?php

declare(strict_types=1);

namespace App\Support\Site;

/**
 * Reads a posted form field as text ('' when it is missing or not text). The site's PX forms are checked by their
 * form requests (app/Http/Requests/Site); this is for code that reads a field by a name it is given, such as
 * App\Services\Site\Categories::fromInput().
 */
class Input
{
    public static function raw(string $k): string
    {
        $v = request()->post($k);

        return is_scalar($v) ? (string) $v : '';
    }
}
