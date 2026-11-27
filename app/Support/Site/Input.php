<?php

namespace App\Support\Site;

use App\Exceptions\Site\UserError;
use DateTimeImmutable;

/** Reads and checks posted form fields. Problems throw UserError with a message for the person. */
class Input
{
    public static function raw(string $k): string
    {
        $v = request()->post($k);

        return is_scalar($v) ? (string) $v : '';
    }

    public static function has(string $k): bool
    {
        return request()->request->has($k);
    }

    public static function str(string $k, int $max = 300, bool $required = false): string
    {
        $v = trim(self::raw($k));
        if ($required && $v === '') {
            throw new UserError("Please fill in “{$k}”.");
        }

        return mb_substr($v, 0, $max);
    }

    public static function num(string $k, ?float $min = null, ?float $max = null, bool $required = true): ?float
    {
        $raw = trim(self::raw($k));
        if ($raw === '') {
            if ($required) {
                throw new UserError("Please enter a number for “{$k}”.");
            }

            return null;
        }
        if (! is_numeric($raw)) {
            throw new UserError("“{$k}” must be a number.");
        }
        $v = (float) $raw;
        if ($min !== null && $v < $min) {
            throw new UserError("“{$k}” must be at least $min.");
        }
        if ($max !== null && $v > $max) {
            throw new UserError("“{$k}” must be at most $max.");
        }

        return $v;
    }

    public static function id(string $k = 'id'): int
    {
        $v = filter_var(self::raw($k), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($v === false) {
            throw new UserError('Missing record id.');
        }

        return $v;
    }

    /** A posted id of one of this user's rows in $table; anything else is refused. */
    public static function own(string $table, string $k = 'id', string $message = 'Not found.'): int
    {
        $id = self::id($k);
        if (! Owner::owns($table, $id)) {
            throw new UserError($message);
        }

        return $id;
    }

    public static function date(string $k = 'd'): string
    {
        $v = self::raw($k);
        $d = DateTimeImmutable::createFromFormat('!Y-m-d', $v);
        if (! $d || $d->format('Y-m-d') !== $v) {
            throw new UserError('Please enter a valid date.');
        }

        return $v;
    }

    /** A 'YYYY-MM' month, or null when empty and not required. */
    public static function month(string $k, bool $required = true, string $message = 'Choose a valid month.'): ?string
    {
        $v = trim(self::raw($k));
        if ($v === '' && ! $required) {
            return null;
        }
        if (! preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $v)) {
            throw new UserError($message);
        }

        return $v;
    }

    /** A posted account id, or null when none was chosen. Rejects ids that aren't this user's active accounts. */
    public static function account(string $k = 'account_id'): ?int
    {
        $v = (int) self::raw($k);
        if ($v <= 0) {
            return null;
        }
        if (! Owner::table('accounts')->where('id', $v)->where('active', 1)->exists()) {
            throw new UserError('Unknown account.');
        }

        return $v;
    }
}
