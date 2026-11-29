<?php

declare(strict_types=1);

namespace App\Http\Controllers\Site\Money\Income\Form\Store;

use App\Http\Controllers\Controller;
use App\Http\Requests\Site\Money\Income\Form\Store\ValidateIncomePlanIncomeStore;
use App\Repositories\Site\Money\Income\Form\Store\IIncomePlanIncomeStoreRepository;
use App\Traits\BaseTrait;
use Illuminate\Http\JsonResponse;

/**
 * Money → Income plan: what you expect to earn (site.sections.income).
 * Called by PX from public/js/site/money/calls/incomePlanIncomeStore.js.
 */
class IncomePlanIncomeStoreController extends Controller
{
    use BaseTrait;

    public function __construct(private IIncomePlanIncomeStoreRepository $iIncomePlanIncomeStoreRepo)
    {
        $this->middleware(['auth:web']);
        $this->lang = 'site.money.income.form.store';
        $this->middleware(function ($request, $next) {
            $request->merge(['lang' => $this->lang]);
            return $next($request);
        });
    }

    /**
     * Add fixed, extra or future income to the plan.
     *
     * @param ValidateIncomePlanIncomeStore $request
     * @return JsonResponse
     */
    public function store(ValidateIncomePlanIncomeStore $request): JsonResponse
    {
        return $this->iIncomePlanIncomeStoreRepo->store($request);
    }

    /**
     * Remove a line from the plan.
     *
     * @param ValidateIncomePlanIncomeStore $request
     * @return JsonResponse
     */
    public function delete(ValidateIncomePlanIncomeStore $request): JsonResponse
    {
        return $this->iIncomePlanIncomeStoreRepo->delete($request);
    }
}
