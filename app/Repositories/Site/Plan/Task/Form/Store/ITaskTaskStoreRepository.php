<?php

declare(strict_types=1);

namespace App\Repositories\Site\Plan\Task\Form\Store;

use App\Http\Requests\Site\Plan\Task\Form\Store\ValidateTaskTaskStore;
use Illuminate\Http\JsonResponse;

interface ITaskTaskStoreRepository
{
    public function store(ValidateTaskTaskStore $request): JsonResponse;

    public function update(ValidateTaskTaskStore $request): JsonResponse;

    public function toggle(ValidateTaskTaskStore $request): JsonResponse;

    public function delete(ValidateTaskTaskStore $request): JsonResponse;
}
