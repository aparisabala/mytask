<?php

namespace App\Services\Site;

use App\Exceptions\Site\UserError;
use App\Support\Site\Input;

/**
 * Types of income and costs: the built-in ones (config site.income_categories / site.expense_categories)
 * plus the user's own, kept in their settings (custom_income_categories / custom_expense_categories, JSON).
 * Removing your own type keeps the entries that use it.
 */
class Categories
{
    public const KINDS = ['income' => 'Income', 'expense' => 'Cost'];

    /** Built-in and your own types for 'income' or 'expense'. */
    public static function all(string $kind): array
    {
        return array_values(array_unique([...self::builtIn($kind), ...self::custom($kind)]));
    }

    public static function builtIn(string $kind): array
    {
        return (array) config($kind === 'income' ? 'site.income_categories' : 'site.expense_categories', []);
    }

    /** Your own types. */
    public static function custom(string $kind): array
    {
        $list = json_decode((string) setting("custom_{$kind}_categories", '[]'), true);

        return is_array($list) ? array_values(array_filter($list, 'is_string')) : [];
    }

    /** Adds one of your own types (if it isn't there yet) and returns its name as stored. */
    public static function add(string $kind, string $name): string
    {
        if (! isset(self::KINDS[$kind])) {
            throw new UserError('Choose income or cost.');
        }
        $name = trim(preg_replace('/\s+/', ' ', $name));
        if ($name === '' || mb_strlen($name) > 60) {
            throw new UserError('Give the new type a name (up to 60 characters).');
        }
        if (str_contains($name, '|')) {
            throw new UserError('A type name can’t contain “|”.');
        }
        foreach (self::all($kind) as $existing) {
            if (mb_strtolower($existing) === mb_strtolower($name)) {
                return $existing; // already there: use it
            }
        }
        $list = self::custom($kind);
        $list[] = $name;
        set_setting("custom_{$kind}_categories", json_encode($list, JSON_UNESCAPED_UNICODE));

        return $name;
    }

    public static function remove(string $kind, string $name): void
    {
        $list = array_values(array_filter(self::custom($kind), fn ($c) => $c !== $name));
        set_setting("custom_{$kind}_categories", json_encode($list, JSON_UNESCAPED_UNICODE));
    }

    /**
     * The type chosen in a form: a select field $field with "income|Type" (or "income|__new" / "expense|__new"
     * plus a name in $newField for a new type, which is then saved as one of yours). Returns [kind, type].
     */
    public static function fromInput(string $field = 'cat', string $newField = 'new_cat'): array
    {
        [$kind, $cat] = array_pad(explode('|', Input::raw($field), 2), 2, '');
        if (! isset(self::KINDS[$kind])) {
            throw new UserError('Choose a type from the list.');
        }
        if ($cat === '__new') {
            return [$kind, self::add($kind, Input::raw($newField))];
        }
        if (! in_array($cat, self::all($kind), true)) {
            throw new UserError('Choose a type from the list.');
        }

        return [$kind, $cat];
    }
}
