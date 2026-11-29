<?php

declare(strict_types=1);

namespace App\Http\Requests\Site\Settings\Plan\Form\Update;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\ValidationException;

/**
 * Settings → Plan form. Shares are entered as percentages (0 to 100) and stored as fractions.
 */
class ValidateSettingPlanUpdate extends FormRequest
{
    /**
     * Any signed-in user may change their own settings (the route requires auth:web).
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
            'start' => ['required', 'date_format:Y-m'],
            'buffer_share' => ['required', 'numeric', 'between:0,100'],
            'allowance_share' => ['required', 'numeric', 'between:0,100'],
            'allowance_threshold' => ['required', 'numeric', 'min:0'],
            'usd_rate' => ['required', 'numeric', 'between:1,1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'start.required' => pxLang('site.settings.plan.form.update', 'errors.start'),
            'start.date_format' => pxLang('site.settings.plan.form.update', 'errors.start'),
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
