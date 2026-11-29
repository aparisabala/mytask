<?php

declare(strict_types=1);

namespace App\Repositories\Site\Settings\Plan\Form\Update;

use App\Http\Requests\Site\Settings\Plan\Form\Update\ValidateSettingPlanUpdate;
use App\Models\Setting;
use App\Repositories\Site\SiteRepository;
use Illuminate\Http\JsonResponse;

/**
 * Settings → Plan: saves the plan start month and the money rules.
 */
class SettingPlanUpdateRepository extends SiteRepository implements ISettingPlanUpdateRepository
{
    /**
     * Save the plan settings. Saving also confirms the start month, which hides the Home page's
     * "check your start month" step.
     *
     * @param ValidateSettingPlanUpdate $request
     * @return JsonResponse
     */
    public function update(ValidateSettingPlanUpdate $request): JsonResponse
    {
        $in = $request->validated();

        return $this->transaction('Setting_plan_update_error', function () use ($in, $request): JsonResponse {
            Setting::put('start', (string) $in['start']);
            // the form shows percentages; the plan works with fractions
            Setting::put('buffer_share', (string) ((float) $in['buffer_share'] / 100));
            Setting::put('allowance_share', (string) ((float) $in['allowance_share'] / 100));
            Setting::put('allowance_threshold', (string) (float) $in['allowance_threshold']);
            Setting::put('usd_rate', (string) (float) $in['usd_rate']);
            Setting::put('start_confirmed', '1');

            return $this->saved($this->text($request, 'saved'));
        });
    }
}
