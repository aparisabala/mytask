<?php

declare(strict_types=1);

namespace App\Repositories\Site\Goals\Language\Form\Store;

use App\Http\Requests\Site\Goals\Language\Form\Store\ValidateLanguageLanguageStore;
use Illuminate\Http\JsonResponse;

interface ILanguageLanguageStoreRepository
{
    public function store(ValidateLanguageLanguageStore $request): JsonResponse;

    public function update(ValidateLanguageLanguageStore $request): JsonResponse;

    public function delete(ValidateLanguageLanguageStore $request): JsonResponse;
}
