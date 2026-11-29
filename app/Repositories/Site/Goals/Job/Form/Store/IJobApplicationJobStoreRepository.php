<?php

declare(strict_types=1);

namespace App\Repositories\Site\Goals\Job\Form\Store;

use App\Http\Requests\Site\Goals\Job\Form\Store\ValidateJobApplicationJobStore;
use Illuminate\Http\JsonResponse;

interface IJobApplicationJobStoreRepository
{
    public function store(ValidateJobApplicationJobStore $request): JsonResponse;

    public function status(ValidateJobApplicationJobStore $request): JsonResponse;

    public function delete(ValidateJobApplicationJobStore $request): JsonResponse;
}
