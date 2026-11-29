<?php

declare(strict_types=1);

namespace App\Repositories\Site\Goals\Study\Form\Store;

use App\Http\Requests\Site\Goals\Study\Form\Store\ValidateStudyLogStudyStore;
use Illuminate\Http\JsonResponse;

interface IStudyLogStudyStoreRepository
{
    public function store(ValidateStudyLogStudyStore $request): JsonResponse;

    public function delete(ValidateStudyLogStudyStore $request): JsonResponse;
}
