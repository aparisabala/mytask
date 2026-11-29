<?php

declare(strict_types=1);

namespace App\Http\Requests\Site\Home\Setup\Form\Update;

use App\Http\Requests\Site\SiteFormRequest;

/**
 * Home → Get started checklist: step is "no_debts" for the "None" button, empty to hide the checklist.
 * Messages: errors.<field> in resources/lang/en/site/home/setup/form/update/index.php.
 */
class ValidateSettingSetupUpdate extends SiteFormRequest
{
    protected const LANG = 'site.home.setup.form.update';

    /**
     * The rules of the action being called.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return match ($this->action()) {
            'update' => ['step' => ['nullable', 'in:no_debts']],
            default => [],
        };
    }
}
