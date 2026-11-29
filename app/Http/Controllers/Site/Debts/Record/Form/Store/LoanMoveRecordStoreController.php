<?php

declare(strict_types=1);

namespace App\Http\Controllers\Site\Debts\Record\Form\Store;

use App\Http\Controllers\Controller;
use App\Http\Requests\Site\Debts\Record\Form\Store\ValidateLoanMoveRecordStore;
use App\Repositories\Site\Debts\Record\Form\Store\ILoanMoveRecordStoreRepository;
use App\Traits\BaseTrait;
use Illuminate\Http\JsonResponse;

/**
 * Debts → records on a debt: payments and additions, one at a time or for all debts at once (site.sections.sheet).
 * Called by PX from public/js/site/debts/calls/loanMoveRecordStore.js.
 */
class LoanMoveRecordStoreController extends Controller
{
    use BaseTrait;

    public function __construct(private ILoanMoveRecordStoreRepository $iLoanMoveRecordStoreRepo)
    {
        $this->middleware(['auth:web']);
        $this->lang = 'site.debts.record.form.store';
        $this->middleware(function ($request, $next) {
            $request->merge(['lang' => $this->lang]);
            return $next($request);
        });
    }

    /**
     * Record a payment on, or an addition to, one debt.
     *
     * @param ValidateLoanMoveRecordStore $request
     * @return JsonResponse
     */
    public function store(ValidateLoanMoveRecordStore $request): JsonResponse
    {
        return $this->iLoanMoveRecordStoreRepo->store($request);
    }

    /**
     * Record this month's payments (and additions) for all debts at once.
     *
     * @param ValidateLoanMoveRecordStore $request
     * @return JsonResponse
     */
    public function sheet(ValidateLoanMoveRecordStore $request): JsonResponse
    {
        return $this->iLoanMoveRecordStoreRepo->sheet($request);
    }

    /**
     * Delete a record.
     *
     * @param ValidateLoanMoveRecordStore $request
     * @return JsonResponse
     */
    public function delete(ValidateLoanMoveRecordStore $request): JsonResponse
    {
        return $this->iLoanMoveRecordStoreRepo->delete($request);
    }
}
