<?php

declare(strict_types=1);

namespace App\Repositories\Site\Goals\Stage\Form\Store;

use App\Http\Requests\Site\Goals\Stage\Form\Store\ValidateLangStageStageStore;
use Illuminate\Http\JsonResponse;

interface ILangStageStageStoreRepository
{
    public function store(ValidateLangStageStageStore $request): JsonResponse;

    public function update(ValidateLangStageStageStore $request): JsonResponse;

    public function delete(ValidateLangStageStageStore $request): JsonResponse;
}
