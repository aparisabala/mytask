<?php

declare(strict_types=1);

namespace App\Repositories\Site\Money\Account\Form\Store;

use App\Http\Requests\Site\Money\Account\Form\Store\ValidateAccountAccountStore;
use Illuminate\Http\JsonResponse;

interface IAccountAccountStoreRepository
{
    public function store(ValidateAccountAccountStore $request): JsonResponse;

    public function balance(ValidateAccountAccountStore $request): JsonResponse;

    public function update(ValidateAccountAccountStore $request): JsonResponse;

    public function delete(ValidateAccountAccountStore $request): JsonResponse;
}
