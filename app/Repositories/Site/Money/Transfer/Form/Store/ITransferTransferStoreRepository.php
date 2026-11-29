<?php

declare(strict_types=1);

namespace App\Repositories\Site\Money\Transfer\Form\Store;

use App\Http\Requests\Site\Money\Transfer\Form\Store\ValidateTransferTransferStore;
use Illuminate\Http\JsonResponse;

interface ITransferTransferStoreRepository
{
    public function store(ValidateTransferTransferStore $request): JsonResponse;

    public function delete(ValidateTransferTransferStore $request): JsonResponse;
}
