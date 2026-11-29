<?php

declare(strict_types=1);

namespace App\Repositories\Site\Money\Payment\Form\Store;

use App\Http\Requests\Site\Money\Payment\Form\Store\ValidatePaymentPaymentStore;
use Illuminate\Http\JsonResponse;

interface IPaymentPaymentStoreRepository
{
    public function store(ValidatePaymentPaymentStore $request): JsonResponse;

    public function paid(ValidatePaymentPaymentStore $request): JsonResponse;

    public function delete(ValidatePaymentPaymentStore $request): JsonResponse;
}
