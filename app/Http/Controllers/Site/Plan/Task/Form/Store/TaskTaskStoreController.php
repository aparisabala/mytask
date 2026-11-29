<?php

declare(strict_types=1);

namespace App\Http\Controllers\Site\Plan\Task\Form\Store;

use App\Http\Controllers\Controller;
use App\Http\Requests\Site\Plan\Task\Form\Store\ValidateTaskTaskStore;
use App\Repositories\Site\Plan\Task\Form\Store\ITaskTaskStoreRepository;
use App\Traits\BaseTrait;
use Illuminate\Http\JsonResponse;

/**
 * Goals → Plan and Home → This month: the tasks of the 36-month plan. Shown on the Goals page (site.sections.plan) and Home.
 * Called by PX from public/js/site/plan/calls/taskTaskStore.js.
 */
class TaskTaskStoreController extends Controller
{
    use BaseTrait;

    public function __construct(private ITaskTaskStoreRepository $iTaskTaskStoreRepo)
    {
        $this->middleware(['auth:web']);
        $this->lang = 'site.plan.task.form.store';
        $this->middleware(function ($request, $next) {
            $request->merge(['lang' => $this->lang]);
            return $next($request);
        });
    }

    /**
     * Add a task at the end of a month.
     *
     * @param ValidateTaskTaskStore $request
     * @return JsonResponse
     */
    public function store(ValidateTaskTaskStore $request): JsonResponse
    {
        return $this->iTaskTaskStoreRepo->store($request);
    }

    /**
     * Change the text of a task.
     *
     * @param ValidateTaskTaskStore $request
     * @return JsonResponse
     */
    public function update(ValidateTaskTaskStore $request): JsonResponse
    {
        return $this->iTaskTaskStoreRepo->update($request);
    }

    /**
     * Tick or untick a task.
     *
     * @param ValidateTaskTaskStore $request
     * @return JsonResponse
     */
    public function toggle(ValidateTaskTaskStore $request): JsonResponse
    {
        return $this->iTaskTaskStoreRepo->toggle($request);
    }

    /**
     * Delete a task.
     *
     * @param ValidateTaskTaskStore $request
     * @return JsonResponse
     */
    public function delete(ValidateTaskTaskStore $request): JsonResponse
    {
        return $this->iTaskTaskStoreRepo->delete($request);
    }
}
