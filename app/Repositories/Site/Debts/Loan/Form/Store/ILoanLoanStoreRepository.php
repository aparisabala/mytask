<?php

declare(strict_types=1);

namespace App\Repositories\Site\Debts\Loan\Form\Store;

use App\Http\Requests\Site\Debts\Loan\Form\Store\ValidateLoanLoanStore;
use Illuminate\Http\JsonResponse;

interface ILoanLoanStoreRepository
{
    public function store(ValidateLoanLoanStore $request): JsonResponse;

    public function update(ValidateLoanLoanStore $request): JsonResponse;

    public function delete(ValidateLoanLoanStore $request): JsonResponse;
}
