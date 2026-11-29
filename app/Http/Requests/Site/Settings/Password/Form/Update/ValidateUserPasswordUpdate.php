<?php

declare(strict_types=1);

namespace App\Http\Requests\Site\Settings\Password\Form\Update;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\ValidationException;

/**
 * Settings → Account: change password. Passwords are kept exactly as typed (SiteServiceProvider stops the
 * framework trimming these fields). Whether "current" is right is checked in the repository.
 */
class ValidateUserPasswordUpdate extends FormRequest
{
    /**
     * Any signed-in user may change their own password (the route requires auth:web).
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        $min = (int) config('site.password_min');

        return [
            'current' => ['required', 'string'],
            'new' => ['required', 'string', 'min:'.$min, 'max:200'],
            'new2' => ['required', 'string', 'same:new'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        $lang = 'site.settings.password.form.update';

        return [
            'new.min' => __('site/settings/password/form/update/index.errors.short', ['min' => (int) config('site.password_min')]),
            'new.max' => pxLang($lang, 'errors.long'),
            'new2.same' => pxLang($lang, 'errors.mismatch'),
        ];
    }

    /**
     * Answer with the PX validation envelope, shown next to each field.
     */
    protected function failedValidation(Validator $validator): void
    {
        $response = response()->json([
            'success' => false,
            'errors' => $validator->errors(),
        ]);
        throw (new ValidationException($validator, $response))->errorBag($this->errorBag);
    }
}
