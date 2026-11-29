<?php

declare(strict_types=1);

namespace App\Http\Controllers\Site\Home\Setup\Form\Update;

use App\Http\Controllers\Controller;
use App\Http\Requests\Site\Home\Setup\Form\Update\ValidateSettingSetupUpdate;
use App\Repositories\Site\Home\Setup\Form\Update\ISettingSetupUpdateRepository;
use App\Traits\BaseTrait;
use Illuminate\Http\JsonResponse;

/**
 * Home → Get started checklist: hide it, or say you have no debts. The checklist is part of the Home page (site.pages.home).
 * Called by PX from public/js/site/home/calls/settingSetupUpdate.js.
 */
class SettingSetupUpdateController extends Controller
{
    use BaseTrait;

    public function __construct(private ISettingSetupUpdateRepository $iSettingSetupUpdateRepo)
    {
        $this->middleware(['auth:web']);
        $this->lang = 'site.home.setup.form.update';
        $this->middleware(function ($request, $next) {
            $request->merge(['lang' => $this->lang]);
            return $next($request);
        });
    }

    /**
     * Hide the checklist, or (step = no_debts) tick "Add what you owe".
     *
     * @param ValidateSettingSetupUpdate $request
     * @return JsonResponse
     */
    public function update(ValidateSettingSetupUpdate $request): JsonResponse
    {
        return $this->iSettingSetupUpdateRepo->update($request);
    }
}
