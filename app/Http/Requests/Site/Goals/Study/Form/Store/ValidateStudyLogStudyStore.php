<?php

declare(strict_types=1);

namespace App\Http\Requests\Site\Goals\Study\Form\Store;

use App\Http\Requests\Site\SiteFormRequest;

/**
 * Study log: which of your learning items, the date, minutes and how many units you learnt.
 * Messages: errors.<field> in resources/lang/en/site/goals/study/form/store/index.php.
 */
class ValidateStudyLogStudyStore extends SiteFormRequest
{
    protected const LANG = 'site.goals.study.form.store';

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
                'd' => ['required', 'date_format:Y-m-d'],
                'minutes' => ['required', 'integer', 'between:1,1440'],
                'words' => ['nullable', 'integer', 'between:0,100000'],
                'skill' => ['nullable', 'string', 'max:30'],
                'note' => ['nullable', 'string', 'max:200'],
            ],
            'delete' => ['id' => ['required', 'integer', 'min:1']],
            default => [],
        };
    }
}
