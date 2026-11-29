<?php

declare(strict_types=1);

namespace App\Repositories\Site\Debts\Lent\Form\Store;

use App\Http\Requests\Site\Debts\Lent\Form\Store\ValidateLendingLentStore;
use Illuminate\Http\JsonResponse;

interface ILendingLentStoreRepository
{
    public function store(ValidateLendingLentStore $request): JsonResponse;

    public function returned(ValidateLendingLentStore $request): JsonResponse;

    public function due(ValidateLendingLentStore $request): JsonResponse;

    public function delete(ValidateLendingLentStore $request): JsonResponse;
}
