<?php

declare(strict_types=1);

namespace App\Http\Requests\Site;

use App\Support\Site\Owner;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Lang;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Exists;
use Illuminate\Validation\ValidationException;

/**
 * Base for the site app's form requests (app/Http/Requests/Site/**).
 *
 * - One request serves every action of its controller (store, update, delete, ...): rules() picks the rules
 *   for the action being called (see action()).
 * - Each field has one message, the line errors.<field> of the form's language file (LANG), so a person reads
 *   what to fix ("Enter an amount of at least 0.01") whatever rule failed.
 * - A failed check answers with the PX validation envelope. Its emsg is the first message, which PX shows in
 *   its error toast; forms that are on the page many times (row buttons) have no #<field>_error to show it in.
 */
abstract class SiteFormRequest extends FormRequest
{
    /** The form's language key, as set by its controller (for example "site.money.entry.form.store"). */
    protected const LANG = '';

    /** Any signed-in user may change their own data (the routes require auth:web; rows are checked by owner). */
    public function authorize(): bool
    {
        return true;
    }

    /** The controller method being called ("store", "delete", ...). */
    protected function action(): string
    {
        return (string) $this->route()?->getActionMethod();
    }

    /**
     * errors.<field> for every field that has such a line.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        $messages = [];
        foreach (array_keys($this->rules()) as $field) {
            $line = $this->line('errors.'.$field);
            if ($line !== null) {
                $messages[$field.'.*'] = $line;
            }
        }

        return $messages;
    }

    /** A line of the form's language file, or null when it has none. */
    protected function line(string $key): ?string
    {
        $file = (string) (config('pxcommands.language')[static::LANG] ?? '');
        $full = $file.'.'.$key;

        return ($file !== '' && Lang::has($full)) ? (string) __($full) : null;
    }

    /** The id of one of the signed-in user's rows in $table. */
    protected function own(string $table): Exists
    {
        return Rule::exists($table, 'id')->where('user_id', Owner::id());
    }

    /**
     * An optional account: empty, or one of the user's active accounts.
     *
     * @return array<int, mixed>
     */
    protected function account(): array
    {
        return ['nullable', 'integer', Rule::exists('accounts', 'id')->where('user_id', Owner::id())->where('active', 1)];
    }

    /** Answer with the PX validation envelope. */
    protected function failedValidation(Validator $validator): void
    {
        $errors = $validator->errors();
        $response = response()->json([
            'success' => false,
            'errors' => $errors,
            'emsg' => e((string) $errors->first()),
        ]);
        throw (new ValidationException($validator, $response))->errorBag($this->errorBag);
    }
}
