<?php

declare(strict_types=1);

namespace App\Http\Controllers\Site\Money\Account\Form\Store;

use App\Http\Controllers\Controller;
use App\Http\Requests\Site\Money\Account\Form\Store\ValidateAccountAccountStore;
use App\Repositories\Site\Money\Account\Form\Store\IAccountAccountStoreRepository;
use App\Traits\BaseTrait;
use Illuminate\Http\JsonResponse;

/**
 * Money → Balances: your accounts and their balances (site.sections.balances).
 * Called by PX from public/js/site/money/calls/accountAccountStore.js.
 */
class AccountAccountStoreController extends Controller
{
    use BaseTrait;

    public function __construct(private IAccountAccountStoreRepository $iAccountAccountStoreRepo)
    {
        $this->middleware(['auth:web']);
        $this->lang = 'site.money.account.form.store';
        $this->middleware(function ($request, $next) {
            $request->merge(['lang' => $this->lang]);
            return $next($request);
        });
    }

    /**
     * Add an account, with its starting balance when given.
     *
     * @param ValidateAccountAccountStore $request
     * @return JsonResponse
     */
    public function store(ValidateAccountAccountStore $request): JsonResponse
    {
        return $this->iAccountAccountStoreRepo->store($request);
    }

    /**
     * Record what an account holds today.
     *
     * @param ValidateAccountAccountStore $request
     * @return JsonResponse
     */
    public function balance(ValidateAccountAccountStore $request): JsonResponse
    {
        return $this->iAccountAccountStoreRepo->balance($request);
    }

    /**
     * Rename an account or change its kind.
     *
     * @param ValidateAccountAccountStore $request
     * @return JsonResponse
     */
    public function update(ValidateAccountAccountStore $request): JsonResponse
    {
        return $this->iAccountAccountStoreRepo->update($request);
    }

    /**
     * Remove an account. Its income, costs and payments are kept without it.
     *
     * @param ValidateAccountAccountStore $request
     * @return JsonResponse
     */
    public function delete(ValidateAccountAccountStore $request): JsonResponse
    {
        return $this->iAccountAccountStoreRepo->delete($request);
    }
}
