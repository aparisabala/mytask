<?php

declare(strict_types=1);

namespace App\Repositories\Site\Money\Income\Form\Store;

use App\Http\Requests\Site\Money\Income\Form\Store\ValidateIncomePlanIncomeStore;
use Illuminate\Http\JsonResponse;

interface IIncomePlanIncomeStoreRepository
{
    public function store(ValidateIncomePlanIncomeStore $request): JsonResponse;

    public function delete(ValidateIncomePlanIncomeStore $request): JsonResponse;
}
