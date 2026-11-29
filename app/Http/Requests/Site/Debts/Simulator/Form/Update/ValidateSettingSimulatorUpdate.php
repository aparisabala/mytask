<?php

declare(strict_types=1);

namespace App\Http\Requests\Site\Debts\Simulator\Form\Update;

use App\Http\Requests\Site\SiteFormRequest;

/**
 * Simulator: monthly family and personal costs, whether you negotiate a lower rate (rate2 from month neg_month), and the scenario.
 * Messages: errors.<field> in resources/lang/en/site/debts/simulator/form/update/index.php.
 */
class ValidateSettingSimulatorUpdate extends SiteFormRequest
{
    protected const LANG = 'site.debts.simulator.form.update';

    /**
     * The rules of the action being called.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return match ($this->action()) {
            'update' => [
                'family' => ['required', 'numeric', 'min:0'],
                'personal' => ['required', 'numeric', 'min:0'],
                'negotiate' => ['nullable', 'in:1'],
                'rate2' => ['required', 'numeric', 'between:0,100'],
                'neg_month' => ['required', 'integer', 'between:1,36'],
                'scenario' => ['nullable', 'string', 'max:20'],
            ],
            default => [],
        };
    }
}
