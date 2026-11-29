<?php

declare(strict_types=1);

namespace App\Repositories\Site\Debts\Simulator\Form\Update;

use App\Http\Requests\Site\Debts\Simulator\Form\Update\ValidateSettingSimulatorUpdate;
use App\Repositories\Site\SiteRepository;
use App\Services\Site\Settings;
use Illuminate\Http\JsonResponse;

/**
 * Debts → Simulator. Its assumptions are settings, read by the plan model for the debt-free date.
 */
class SettingSimulatorUpdateRepository extends SiteRepository implements ISettingSimulatorUpdateRepository
{
    /**
     * Save the simulator's assumptions. An unknown scenario is the base one.
     *
     * @param ValidateSettingSimulatorUpdate $request
     * @return JsonResponse
     */
    public function update(ValidateSettingSimulatorUpdate $request): JsonResponse
    {
        $in = $request->validated();
        $scenario = $this->str($in, 'scenario') ?: 'base';
        $values = [
            'family' => (string) (float) $in['family'],
            'personal' => (string) (float) $in['personal'],
            'negotiate' => $this->str($in, 'negotiate') === '1' ? '1' : '0',
            'rate2' => (string) (float) $in['rate2'],
            'neg_month' => (string) (int) $in['neg_month'],
            'scenario' => isset(config('site.scenarios')[$scenario]) ? $scenario : 'base',
        ];

        return $this->transaction('Setting_simulator_update_error', function () use ($values, $request): JsonResponse {
            foreach ($values as $key => $value) {
                Settings::set($key, $value);
            }

            return $this->saved($this->text($request, 'saved'));
        });
    }
}
