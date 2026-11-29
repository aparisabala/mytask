<?php

declare(strict_types=1);

namespace App\Http\Controllers\Site\Money\Transfer\Form\Store;

use App\Http\Controllers\Controller;
use App\Http\Requests\Site\Money\Transfer\Form\Store\ValidateTransferTransferStore;
use App\Repositories\Site\Money\Transfer\Form\Store\ITransferTransferStoreRepository;
use App\Traits\BaseTrait;
use Illuminate\Http\JsonResponse;

/**
 * Money → Balances → Move money between your accounts (site.sections.balances).
 * Called by PX from public/js/site/money/calls/transferTransferStore.js.
 */
class TransferTransferStoreController extends Controller
{
    use BaseTrait;

    public function __construct(private ITransferTransferStoreRepository $iTransferTransferStoreRepo)
    {
        $this->middleware(['auth:web']);
        $this->lang = 'site.money.transfer.form.store';
        $this->middleware(function ($request, $next) {
            $request->merge(['lang' => $this->lang]);
            return $next($request);
        });
    }

    /**
     * Record money moved from one account to another.
     *
     * @param ValidateTransferTransferStore $request
     * @return JsonResponse
     */
    public function store(ValidateTransferTransferStore $request): JsonResponse
    {
        return $this->iTransferTransferStoreRepo->store($request);
    }

    /**
     * Delete a transfer.
     *
     * @param ValidateTransferTransferStore $request
     * @return JsonResponse
     */
    public function delete(ValidateTransferTransferStore $request): JsonResponse
    {
        return $this->iTransferTransferStoreRepo->delete($request);
    }
}
