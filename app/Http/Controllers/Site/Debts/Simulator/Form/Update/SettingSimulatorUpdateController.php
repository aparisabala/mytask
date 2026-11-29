<?php

declare(strict_types=1);

namespace App\Http\Controllers\Site\Debts\Simulator\Form\Update;

use App\Http\Controllers\Controller;
use App\Http\Requests\Site\Debts\Simulator\Form\Update\ValidateSettingSimulatorUpdate;
use App\Repositories\Site\Debts\Simulator\Form\Update\ISettingSimulatorUpdateRepository;
use App\Traits\BaseTrait;
use Illuminate\Http\JsonResponse;

/**
 * Debts → Simulator: the assumptions behind the plan's debt-free date (site.sections.simulator).
 * Called by PX from public/js/site/debts/calls/settingSimulatorUpdate.js.
 */
class SettingSimulatorUpdateController extends Controller
{
    use BaseTrait;

    public function __construct(private ISettingSimulatorUpdateRepository $iSettingSimulatorUpdateRepo)
    {
        $this->middleware(['auth:web']);
        $this->lang = 'site.debts.simulator.form.update';
        $this->middleware(function ($request, $next) {
            $request->merge(['lang' => $this->lang]);
            return $next($request);
        });
    }

    /**
     * Save the simulator's assumptions.
     *
     * @param ValidateSettingSimulatorUpdate $request
     * @return JsonResponse
     */
    public function update(ValidateSettingSimulatorUpdate $request): JsonResponse
    {
        return $this->iSettingSimulatorUpdateRepo->update($request);
    }
}
