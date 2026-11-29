<?php

declare(strict_types=1);

namespace App\Http\Controllers\Site\Goals\Job\Form\Store;

use App\Http\Controllers\Controller;
use App\Http\Requests\Site\Goals\Job\Form\Store\ValidateJobApplicationJobStore;
use App\Repositories\Site\Goals\Job\Form\Store\IJobApplicationJobStoreRepository;
use App\Traits\BaseTrait;
use Illuminate\Http\JsonResponse;

/**
 * Goals → Applications: job and client applications (site.sections.jobs).
 * Called by PX from public/js/site/goals/calls/jobApplicationJobStore.js.
 */
class JobApplicationJobStoreController extends Controller
{
    use BaseTrait;

    public function __construct(private IJobApplicationJobStoreRepository $iJobApplicationJobStoreRepo)
    {
        $this->middleware(['auth:web']);
        $this->lang = 'site.goals.job.form.store';
        $this->middleware(function ($request, $next) {
            $request->merge(['lang' => $this->lang]);
            return $next($request);
        });
    }

    /**
     * Add an application.
     *
     * @param ValidateJobApplicationJobStore $request
     * @return JsonResponse
     */
    public function store(ValidateJobApplicationJobStore $request): JsonResponse
    {
        return $this->iJobApplicationJobStoreRepo->store($request);
    }

    /**
     * Change an application's status.
     *
     * @param ValidateJobApplicationJobStore $request
     * @return JsonResponse
     */
    public function status(ValidateJobApplicationJobStore $request): JsonResponse
    {
        return $this->iJobApplicationJobStoreRepo->status($request);
    }

    /**
     * Delete an application.
     *
     * @param ValidateJobApplicationJobStore $request
     * @return JsonResponse
     */
    public function delete(ValidateJobApplicationJobStore $request): JsonResponse
    {
        return $this->iJobApplicationJobStoreRepo->delete($request);
    }
}
