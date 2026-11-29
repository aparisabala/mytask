<?php

declare(strict_types=1);

namespace App\Repositories\Site\Goals\LangTask\Form\Store;

use App\Http\Requests\Site\Goals\LangTask\Form\Store\ValidateLangTaskLangTaskStore;
use Illuminate\Http\JsonResponse;

interface ILangTaskLangTaskStoreRepository
{
    public function store(ValidateLangTaskLangTaskStore $request): JsonResponse;

    public function update(ValidateLangTaskLangTaskStore $request): JsonResponse;

    public function toggle(ValidateLangTaskLangTaskStore $request): JsonResponse;

    public function delete(ValidateLangTaskLangTaskStore $request): JsonResponse;
}
