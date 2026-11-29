<?php

declare(strict_types=1);

namespace App\Http\Requests\Site\Settings\Email\Form\Update;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\ValidationException;

/**
 * Settings → Email reminders form. An empty address means "use my account's email".
 */
class ValidateSettingEmailUpdate extends FormRequest
{
    /**
     * Any signed-in user may change their own reminder settings (the route requires auth:web).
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
        return [
            'reminders_on' => ['nullable', 'in:1'],
            'remind_to' => ['nullable', 'string', 'email', 'max:190'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'remind_to.email' => pxLang('site.settings.email.form.update', 'errors.email'),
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
