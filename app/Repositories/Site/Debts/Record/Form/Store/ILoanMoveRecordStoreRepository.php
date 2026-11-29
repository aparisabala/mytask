<?php

declare(strict_types=1);

namespace App\Repositories\Site\Debts\Record\Form\Store;

use App\Http\Requests\Site\Debts\Record\Form\Store\ValidateLoanMoveRecordStore;
use Illuminate\Http\JsonResponse;

interface ILoanMoveRecordStoreRepository
{
    public function store(ValidateLoanMoveRecordStore $request): JsonResponse;

    public function sheet(ValidateLoanMoveRecordStore $request): JsonResponse;

    public function delete(ValidateLoanMoveRecordStore $request): JsonResponse;
}
