<?php

declare(strict_types=1);

namespace App\Http\Requests\Site\Settings\Category\Form\Store;

use App\Services\Site\Categories;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\ValidationException;

/**
 * Settings → Income & cost types: a kind ("income" or "expense") and a type name. Used to add and to remove.
 */
class ValidateSettingCategoryStore extends FormRequest
{
    /**
     * Any signed-in user may change their own types (the route requires auth:web).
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
            'kind' => ['required', 'in:'.implode(',', array_keys(Categories::KINDS))],
            'name' => ['required', 'string', 'max:60', 'not_regex:/\|/'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        $lang = 'site.settings.category.form.store';

        return [
            'kind.*' => pxLang($lang, 'errors.kind'),
            'name.required' => pxLang($lang, 'errors.name'),
            'name.max' => pxLang($lang, 'errors.name'),
            'name.not_regex' => pxLang($lang, 'errors.bar'),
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
