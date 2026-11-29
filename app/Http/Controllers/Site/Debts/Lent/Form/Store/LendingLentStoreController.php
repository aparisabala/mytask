<?php

declare(strict_types=1);

namespace App\Http\Controllers\Site\Debts\Lent\Form\Store;

use App\Http\Controllers\Controller;
use App\Http\Requests\Site\Debts\Lent\Form\Store\ValidateLendingLentStore;
use App\Repositories\Site\Debts\Lent\Form\Store\ILendingLentStoreRepository;
use App\Traits\BaseTrait;
use Illuminate\Http\JsonResponse;

/**
 * Debts → Money you lent: what others owe you (site.sections.lent).
 * Called by PX from public/js/site/debts/calls/lendingLentStore.js.
 */
class LendingLentStoreController extends Controller
{
    use BaseTrait;

    public function __construct(private ILendingLentStoreRepository $iLendingLentStoreRepo)
    {
        $this->middleware(['auth:web']);
        $this->lang = 'site.debts.lent.form.store';
        $this->middleware(function ($request, $next) {
            $request->merge(['lang' => $this->lang]);
            return $next($request);
        });
    }

    /**
     * Add money you lent.
     *
     * @param ValidateLendingLentStore $request
     * @return JsonResponse
     */
    public function store(ValidateLendingLentStore $request): JsonResponse
    {
        return $this->iLendingLentStoreRepo->store($request);
    }

    /**
     * Mark money you lent as returned; it is added to this month's income.
     *
     * @param ValidateLendingLentStore $request
     * @return JsonResponse
     */
    public function returned(ValidateLendingLentStore $request): JsonResponse
    {
        return $this->iLendingLentStoreRepo->returned($request);
    }

    /**
     * Change the date you expect it back.
     *
     * @param ValidateLendingLentStore $request
     * @return JsonResponse
     */
    public function due(ValidateLendingLentStore $request): JsonResponse
    {
        return $this->iLendingLentStoreRepo->due($request);
    }

    /**
     * Remove money you lent.
     *
     * @param ValidateLendingLentStore $request
     * @return JsonResponse
     */
    public function delete(ValidateLendingLentStore $request): JsonResponse
    {
        return $this->iLendingLentStoreRepo->delete($request);
    }
}
