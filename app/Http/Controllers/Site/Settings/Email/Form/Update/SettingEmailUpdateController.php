<?php

declare(strict_types=1);

namespace App\Http\Controllers\Site\Settings\Email\Form\Update;

use App\Http\Controllers\Controller;
use App\Http\Requests\Site\Settings\Email\Form\Update\ValidateSettingEmailUpdate;
use App\Repositories\Site\Settings\Email\Form\Update\ISettingEmailUpdateRepository;
use App\Traits\BaseTrait;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Settings → Email reminders. The form is part of the Settings page (site.pages.settings).
 */
class SettingEmailUpdateController extends Controller
{
    use BaseTrait;

    public function __construct(private ISettingEmailUpdateRepository $iSettingEmailUpdateRepo)
    {
        $this->middleware(['auth:web']);
        $this->lang = 'site.settings.email.form.update';
        $this->middleware(function ($request, $next) {
            $request->merge(['lang' => $this->lang]);
            return $next($request);
        });
    }

    /**
     * Save whether reminders are on and where they go.
     *
     * @param ValidateSettingEmailUpdate $request
     * @return JsonResponse
     */
    public function update(ValidateSettingEmailUpdate $request): JsonResponse
    {
        return $this->iSettingEmailUpdateRepo->update($request);
    }

    /**
     * Send a test email to the reminder address.
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function test(Request $request): JsonResponse
    {
        return $this->iSettingEmailUpdateRepo->test($request);
    }

    /**
     * Send the reminders that are due now, instead of waiting for the daily run.
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function sendReminders(Request $request): JsonResponse
    {
        return $this->iSettingEmailUpdateRepo->sendReminders($request);
    }
}
