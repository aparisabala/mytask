<?php

declare(strict_types=1);

namespace App\Http\Requests\Site\Plan\Task\Form\Store;

use App\Http\Requests\Site\SiteFormRequest;

/**
 * Plan tasks: month (1 to 36) and text to add one; the task id to change, tick or delete one.
 * Messages: errors.<field> in resources/lang/en/site/plan/task/form/store/index.php.
 */
class ValidateTaskTaskStore extends SiteFormRequest
{
    protected const LANG = 'site.plan.task.form.store';

    /**
     * The rules of the action being called.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return match ($this->action()) {
            'store' => ['m' => ['required', 'integer', 'between:1,36'], 'text' => ['required', 'string', 'max:300']],
            'update' => ['id' => ['required', 'integer', 'min:1'], 'text' => ['required', 'string', 'max:300']],
            'toggle' => ['id' => ['required', 'integer', 'min:1'], 'done' => ['nullable', 'in:1']],
            'delete' => ['id' => ['required', 'integer', 'min:1']],
            default => [],
        };
    }
}
