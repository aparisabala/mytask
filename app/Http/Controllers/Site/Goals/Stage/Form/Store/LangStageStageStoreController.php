<?php

declare(strict_types=1);

namespace App\Http\Controllers\Site\Goals\Stage\Form\Store;

use App\Http\Controllers\Controller;
use App\Http\Requests\Site\Goals\Stage\Form\Store\ValidateLangStageStageStore;
use App\Repositories\Site\Goals\Stage\Form\Store\ILangStageStageStoreRepository;
use App\Traits\BaseTrait;
use Illuminate\Http\JsonResponse;

/**
 * Goals → Learn → Learning curve: the stages of a learning item (site.sections.learn).
 * Called by PX from public/js/site/goals/calls/langStageStageStore.js.
 */
class LangStageStageStoreController extends Controller
{
    use BaseTrait;

    public function __construct(private ILangStageStageStoreRepository $iLangStageStageStoreRepo)
    {
        $this->middleware(['auth:web']);
        $this->lang = 'site.goals.stage.form.store';
        $this->middleware(function ($request, $next) {
            $request->merge(['lang' => $this->lang]);
            return $next($request);
        });
    }

    /**
     * Add a stage.
     *
     * @param ValidateLangStageStageStore $request
     * @return JsonResponse
     */
    public function store(ValidateLangStageStageStore $request): JsonResponse
    {
        return $this->iLangStageStageStoreRepo->store($request);
    }

    /**
     * Change a stage.
     *
     * @param ValidateLangStageStageStore $request
     * @return JsonResponse
     */
    public function update(ValidateLangStageStageStore $request): JsonResponse
    {
        return $this->iLangStageStageStoreRepo->update($request);
    }

    /**
     * Remove a stage. Its months and tasks are kept.
     *
     * @param ValidateLangStageStageStore $request
     * @return JsonResponse
     */
    public function delete(ValidateLangStageStageStore $request): JsonResponse
    {
        return $this->iLangStageStageStoreRepo->delete($request);
    }
}
