<?php

declare(strict_types=1);

namespace App\Http\Controllers\Site\Settings\Plan\Form\Update;

use App\Http\Controllers\Controller;
use App\Http\Requests\Site\Settings\Plan\Form\Update\ValidateSettingPlanUpdate;
use App\Repositories\Site\Settings\Plan\Form\Update\ISettingPlanUpdateRepository;
use App\Traits\BaseTrait;
use Illuminate\Http\JsonResponse;

/**
 * Settings → Plan form: plan start month and money rules. The form is part of the Settings page
 * (site.pages.settings), so this controller only saves it.
 */
class SettingPlanUpdateController extends Controller
{
    use BaseTrait;

    public function __construct(private ISettingPlanUpdateRepository $iSettingPlanUpdateRepo)
    {
        $this->middleware(['auth:web']);
        $this->lang = 'site.settings.plan.form.update';
        $this->middleware(function ($request, $next) {
            $request->merge(['lang' => $this->lang]);
            return $next($request);
        });
    }

    /**
     * Save the plan settings.
     *
     * @param ValidateSettingPlanUpdate $request
     * @return JsonResponse
     */
    public function update(ValidateSettingPlanUpdate $request): JsonResponse
    {
        return $this->iSettingPlanUpdateRepo->update($request);
    }
}
