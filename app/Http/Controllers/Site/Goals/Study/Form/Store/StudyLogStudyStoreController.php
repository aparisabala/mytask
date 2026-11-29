<?php

declare(strict_types=1);

namespace App\Http\Controllers\Site\Goals\Study\Form\Store;

use App\Http\Controllers\Controller;
use App\Http\Requests\Site\Goals\Study\Form\Store\ValidateStudyLogStudyStore;
use App\Repositories\Site\Goals\Study\Form\Store\IStudyLogStudyStoreRepository;
use App\Traits\BaseTrait;
use Illuminate\Http\JsonResponse;

/**
 * Goals → Learn → study log: time spent on a learning item (site.sections.learn).
 * Called by PX from public/js/site/goals/calls/studyLogStudyStore.js.
 */
class StudyLogStudyStoreController extends Controller
{
    use BaseTrait;

    public function __construct(private IStudyLogStudyStoreRepository $iStudyLogStudyStoreRepo)
    {
        $this->middleware(['auth:web']);
        $this->lang = 'site.goals.study.form.store';
        $this->middleware(function ($request, $next) {
            $request->merge(['lang' => $this->lang]);
            return $next($request);
        });
    }

    /**
     * Log study time.
     *
     * @param ValidateStudyLogStudyStore $request
     * @return JsonResponse
     */
    public function store(ValidateStudyLogStudyStore $request): JsonResponse
    {
        return $this->iStudyLogStudyStoreRepo->store($request);
    }

    /**
     * Delete a study log entry.
     *
     * @param ValidateStudyLogStudyStore $request
     * @return JsonResponse
     */
    public function delete(ValidateStudyLogStudyStore $request): JsonResponse
    {
        return $this->iStudyLogStudyStoreRepo->delete($request);
    }
}
