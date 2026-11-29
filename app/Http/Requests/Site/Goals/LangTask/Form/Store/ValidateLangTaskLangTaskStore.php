<?php

declare(strict_types=1);

namespace App\Http\Requests\Site\Goals\LangTask\Form\Store;

use App\Http\Requests\Site\SiteFormRequest;

/**
 * Learning tasks: the item, month and text to add one (scope "stage" adds it to every month of that stage); the task id to change, tick or delete one.
 * Messages: errors.<field> in resources/lang/en/site/goals/lang-task/form/store/index.php.
 */
class ValidateLangTaskLangTaskStore extends SiteFormRequest
{
    protected const LANG = 'site.goals.lang-task.form.store';

    /**
     * The rules of the action being called.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return match ($this->action()) {
            'store' => [
                'lang_id' => ['required', 'integer', $this->own('languages')],
                'm' => ['required', 'integer', 'min:1'],
                'text' => ['required', 'string', 'max:300'],
                'scope' => ['nullable', 'in:month,stage'],
            ],
            'update' => ['id' => ['required', 'integer', 'min:1'], 'text' => ['required', 'string', 'max:300']],
            'toggle' => ['id' => ['required', 'integer', 'min:1'], 'done' => ['nullable', 'in:1']],
            'delete' => ['id' => ['required', 'integer', 'min:1']],
            default => [],
        };
    }
}
