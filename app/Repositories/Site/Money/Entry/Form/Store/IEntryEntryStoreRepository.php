<?php

declare(strict_types=1);

namespace App\Repositories\Site\Money\Entry\Form\Store;

use App\Http\Requests\Site\Money\Entry\Form\Store\ValidateEntryEntryStore;
use Illuminate\Http\JsonResponse;

interface IEntryEntryStoreRepository
{
    public function store(ValidateEntryEntryStore $request): JsonResponse;

    public function delete(ValidateEntryEntryStore $request): JsonResponse;
}
