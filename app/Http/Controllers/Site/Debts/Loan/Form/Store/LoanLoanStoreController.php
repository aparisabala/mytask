<?php

declare(strict_types=1);

namespace App\Http\Controllers\Site\Debts\Loan\Form\Store;

use App\Http\Controllers\Controller;
use App\Http\Requests\Site\Debts\Loan\Form\Store\ValidateLoanLoanStore;
use App\Repositories\Site\Debts\Loan\Form\Store\ILoanLoanStoreRepository;
use App\Traits\BaseTrait;
use Illuminate\Http\JsonResponse;

/**
 * Debts: the money you owe (site.sections.sheet).
 * Called by PX from public/js/site/debts/calls/loanLoanStore.js.
 */
class LoanLoanStoreController extends Controller
{
    use BaseTrait;

    public function __construct(private ILoanLoanStoreRepository $iLoanLoanStoreRepo)
    {
        $this->middleware(['auth:web']);
        $this->lang = 'site.debts.loan.form.store';
        $this->middleware(function ($request, $next) {
            $request->merge(['lang' => $this->lang]);
            return $next($request);
        });
    }

    /**
     * Add a debt.
     *
     * @param ValidateLoanLoanStore $request
     * @return JsonResponse
     */
    public function store(ValidateLoanLoanStore $request): JsonResponse
    {
        return $this->iLoanLoanStoreRepo->store($request);
    }

    /**
     * Change a debt's details.
     *
     * @param ValidateLoanLoanStore $request
     * @return JsonResponse
     */
    public function update(ValidateLoanLoanStore $request): JsonResponse
    {
        return $this->iLoanLoanStoreRepo->update($request);
    }

    /**
     * Delete a debt and its history.
     *
     * @param ValidateLoanLoanStore $request
     * @return JsonResponse
     */
    public function delete(ValidateLoanLoanStore $request): JsonResponse
    {
        return $this->iLoanLoanStoreRepo->delete($request);
    }
}
