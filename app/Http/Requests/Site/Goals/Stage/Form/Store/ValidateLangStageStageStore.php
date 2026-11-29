<?php

declare(strict_types=1);

namespace App\Http\Requests\Site\Goals\Stage\Form\Store;

use App\Http\Requests\Site\SiteFormRequest;

/**
 * Learning curve stages: name, first and last month, goal, target count and exam. The months are checked against the item's length by the repository.
 * Messages: errors.<field> in resources/lang/en/site/goals/stage/form/store/index.php.
 */
class ValidateLangStageStageStore extends SiteFormRequest
{
    protected const LANG = 'site.goals.stage.form.store';

    /**
     * The rules of the action being called.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return match ($this->action()) {
            'store' => ['lang_id' => ['required', 'integer', $this->own('languages')], ...$this->stage()],
            'update' => ['id' => ['required', 'integer', $this->own('lang_stages')], ...$this->stage()],
            'delete' => ['id' => ['required', 'integer', 'min:1']],
            default => [],
        };
    }

    /**
     * The fields of a stage.
     *
     * @return array<string, array<int, string>>
     */
    private function stage(): array
    {
        return [
            'name' => ['required', 'string', 'max:60'],
            'from_m' => ['required', 'integer', 'min:1'],
            'to_m' => ['required', 'integer', 'min:1'],
            'goal' => ['nullable', 'string', 'max:500'],
            'target' => ['nullable', 'integer', 'between:0,10000000'],
            'exam' => ['nullable', 'string', 'max:60'],
        ];
    }
}
