<?php

declare(strict_types=1);

namespace App\Http\Requests\Site\Goals\Language\Form\Store;

use App\Http\Requests\Site\SiteFormRequest;
use App\Services\Site\Languages;

/**
 * Learning items: a starting template (or your own), name, start month, length in months, unit and daily minutes.
 * Messages: errors.<field> in resources/lang/en/site/goals/language/form/store/index.php.
 */
class ValidateLanguageLanguageStore extends SiteFormRequest
{
    protected const LANG = 'site.goals.language.form.store';

    /**
     * The rules of the action being called.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return match ($this->action()) {
            'store' => [
                'template' => ['nullable', 'string', 'max:30'],
                'name' => ['nullable', 'string', 'max:60'],
                'start' => ['required', 'date_format:Y-m'],
                'months' => ['nullable', 'integer', 'between:1,'.Languages::MONTHS],
                'daily_min' => ['required', 'integer', 'between:5,600'],
                'unit' => ['nullable', 'string', 'max:30'],
            ],
            'update' => [
                'id' => ['required', 'integer', $this->own('languages')],
                'name' => ['required', 'string', 'max:60'],
                'start' => ['required', 'date_format:Y-m'],
                'months' => ['required', 'integer', 'between:1,'.Languages::MONTHS],
                'daily_min' => ['required', 'integer', 'between:5,600'],
                'unit' => ['nullable', 'string', 'max:30'],
            ],
            'delete' => ['id' => ['required', 'integer', 'min:1']],
            default => [],
        };
    }
}
