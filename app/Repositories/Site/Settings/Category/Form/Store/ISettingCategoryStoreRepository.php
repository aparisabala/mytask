<?php

declare(strict_types=1);

namespace App\Repositories\Site\Settings\Category\Form\Store;

use App\Http\Requests\Site\Settings\Category\Form\Store\ValidateSettingCategoryStore;
use Illuminate\Http\JsonResponse;

interface ISettingCategoryStoreRepository
{
    public function store(ValidateSettingCategoryStore $request): JsonResponse;

    public function delete(ValidateSettingCategoryStore $request): JsonResponse;
}
