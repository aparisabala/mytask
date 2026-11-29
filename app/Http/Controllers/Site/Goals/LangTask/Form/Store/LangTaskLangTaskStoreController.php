<?php

declare(strict_types=1);

namespace App\Http\Controllers\Site\Goals\LangTask\Form\Store;

use App\Http\Controllers\Controller;
use App\Http\Requests\Site\Goals\LangTask\Form\Store\ValidateLangTaskLangTaskStore;
use App\Repositories\Site\Goals\LangTask\Form\Store\ILangTaskLangTaskStoreRepository;
use App\Traits\BaseTrait;
use Illuminate\Http\JsonResponse;

/**
 * Goals → Learn → monthly tasks of a learning item (site.sections.learn).
 * Called by PX from public/js/site/goals/calls/langTaskLangTaskStore.js.
 */
class LangTaskLangTaskStoreController extends Controller
{
    use BaseTrait;

    public function __construct(private ILangTaskLangTaskStoreRepository $iLangTaskLangTaskStoreRepo)
    {
        $this->middleware(['auth:web']);
        $this->lang = 'site.goals.lang-task.form.store';
        $this->middleware(function ($request, $next) {
            $request->merge(['lang' => $this->lang]);
            return $next($request);
        });
    }

    /**
     * Add a task to one month, or to every month of the stage that month is in.
     *
     * @param ValidateLangTaskLangTaskStore $request
     * @return JsonResponse
     */
    public function store(ValidateLangTaskLangTaskStore $request): JsonResponse
    {
        return $this->iLangTaskLangTaskStoreRepo->store($request);
    }

    /**
     * Change the text of a task.
     *
     * @param ValidateLangTaskLangTaskStore $request
     * @return JsonResponse
     */
    public function update(ValidateLangTaskLangTaskStore $request): JsonResponse
    {
        return $this->iLangTaskLangTaskStoreRepo->update($request);
    }

    /**
     * Tick or untick a task.
     *
     * @param ValidateLangTaskLangTaskStore $request
     * @return JsonResponse
     */
    public function toggle(ValidateLangTaskLangTaskStore $request): JsonResponse
    {
        return $this->iLangTaskLangTaskStoreRepo->toggle($request);
    }

    /**
     * Delete a task.
     *
     * @param ValidateLangTaskLangTaskStore $request
     * @return JsonResponse
     */
    public function delete(ValidateLangTaskLangTaskStore $request): JsonResponse
    {
        return $this->iLangTaskLangTaskStoreRepo->delete($request);
    }
}
