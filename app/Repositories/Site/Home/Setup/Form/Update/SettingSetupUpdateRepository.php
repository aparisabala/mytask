<?php

declare(strict_types=1);

namespace App\Repositories\Site\Home\Setup\Form\Update;

use App\Http\Requests\Site\Home\Setup\Form\Update\ValidateSettingSetupUpdate;
use App\Repositories\Site\SiteRepository;
use App\Services\Site\Settings;
use Illuminate\Http\JsonResponse;

/**
 * Home → Get started checklist. Both choices are settings: no_debts ticks "Add what you owe" for someone who
 * owes nothing, setup_hidden hides the checklist (see App\Http\Controllers\Site\HomeController).
 */
class SettingSetupUpdateRepository extends SiteRepository implements ISettingSetupUpdateRepository
{
    /**
     * Hide the checklist, or (step = no_debts) tick its debts step.
     *
     * @param ValidateSettingSetupUpdate $request
     * @return JsonResponse
     */
    public function update(ValidateSettingSetupUpdate $request): JsonResponse
    {
        $noDebts = $this->str($request->validated(), 'step') === 'no_debts';

        return $this->transaction('Setting_setup_update_error', function () use ($noDebts, $request): JsonResponse {
            Settings::set($noDebts ? 'no_debts' : 'setup_hidden', '1');

            return $this->saved($this->text($request, $noDebts ? 'no_debts' : 'hidden'));
        });
    }
}
