<?php

declare(strict_types=1);

namespace App\Repositories\Site\Goals\Job\Form\Store;

use App\Http\Requests\Site\Goals\Job\Form\Store\ValidateJobApplicationJobStore;
use App\Models\JobApplication;
use App\Repositories\Site\SiteRepository;
use Illuminate\Http\JsonResponse;

/**
 * Goals → Applications: job and client applications and where each one stands (config('site.job_statuses')).
 */
class JobApplicationJobStoreRepository extends SiteRepository implements IJobApplicationJobStoreRepository
{
    /**
     * Add an application. A new one is "applied" unless another known status was chosen.
     *
     * @param ValidateJobApplicationJobStore $request
     * @return JsonResponse
     */
    public function store(ValidateJobApplicationJobStore $request): JsonResponse
    {
        $in = $request->validated();
        $status = $this->str($in, 'status');
        $status = isset(config('site.job_statuses')[$status]) ? $status : 'applied';

        return $this->transaction('Job_application_store_error', function () use ($in, $status, $request): JsonResponse {
            JobApplication::create(['d' => (string) $in['d'], 'company' => $this->str($in, 'company'), 'role' => $this->str($in, 'role'),
                'channel' => $this->str($in, 'channel'), 'status' => $status, 'rate' => $this->num($in, 'rate'),
                'next_step' => $this->str($in, 'next_step')]);

            return $this->saved($this->text($request, 'added'));
        });
    }

    /**
     * Change an application's status. No message: the list shows it.
     *
     * @param ValidateJobApplicationJobStore $request
     * @return JsonResponse
     */
    public function status(ValidateJobApplicationJobStore $request): JsonResponse
    {
        $in = $request->validated();

        return $this->transaction('Job_application_status_error', function () use ($in): JsonResponse {
            JobApplication::owned()->whereKey((int) $in['id'])->update(['status' => (string) $in['status']]);

            return $this->saved('');
        });
    }

    /**
     * Delete an application.
     *
     * @param ValidateJobApplicationJobStore $request
     * @return JsonResponse
     */
    public function delete(ValidateJobApplicationJobStore $request): JsonResponse
    {
        $id = (int) $request->validated()['id'];

        return $this->transaction('Job_application_delete_error', function () use ($id, $request): JsonResponse {
            JobApplication::owned()->whereKey($id)->delete();

            return $this->saved($this->text($request, 'deleted'));
        });
    }
}
