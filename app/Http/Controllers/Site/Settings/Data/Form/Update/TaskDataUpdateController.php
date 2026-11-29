<?php

declare(strict_types=1);

namespace App\Http\Controllers\Site\Settings\Data\Form\Update;

use App\Http\Controllers\Controller;
use App\Repositories\Site\Settings\Data\Form\Update\ITaskDataUpdateRepository;
use App\Traits\BaseTrait;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Settings → Your data → Reset: removes every plan task, so the user can write their task list from scratch.
 * The button is part of the Settings page (site.pages.settings).
 */
class TaskDataUpdateController extends Controller
{
    use BaseTrait;

    public function __construct(private ITaskDataUpdateRepository $iTaskDataUpdateRepo)
    {
        $this->middleware(['auth:web']);
        $this->lang = 'site.settings.data.form.update';
        $this->middleware(function ($request, $next) {
            $request->merge(['lang' => $this->lang]);
            return $next($request);
        });
    }

    /**
     * Clear all plan tasks.
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function update(Request $request): JsonResponse
    {
        return $this->iTaskDataUpdateRepo->update($request);
    }
}
