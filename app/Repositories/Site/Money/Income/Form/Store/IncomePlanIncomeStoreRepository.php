<?php

declare(strict_types=1);

namespace App\Repositories\Site\Money\Income\Form\Store;

use App\Http\Requests\Site\Money\Income\Form\Store\ValidateIncomePlanIncomeStore;
use App\Models\IncomePlan;
use App\Repositories\Site\SiteRepository;
use App\Services\Site\Categories;
use Illuminate\Http\JsonResponse;

/**
 * Money → Income plan. Every income target in the app is the sum of these lines (App\Services\Site\IncomePlan).
 */
class IncomePlanIncomeStoreRepository extends SiteRepository implements IIncomePlanIncomeStoreRepository
{
    /**
     * Add planned income. Extra income is for one month, so it has no "until".
     *
     * @param ValidateIncomePlanIncomeStore $request
     * @return JsonResponse
     */
    public function store(ValidateIncomePlanIncomeStore $request): JsonResponse
    {
        $in = $request->validated();
        $kind = (string) $in['kind'];
        $from = (string) $in['from_month'];
        $to = $kind === 'extra' ? null : ($this->str($in, 'to_month') ?: null);
        if ($to !== null && $to < $from) {
            return $this->fieldError('to_month', $this->text($request, 'errors.until'));
        }

        return $this->transaction('Income_plan_store_error', function () use ($in, $kind, $from, $to, $request): JsonResponse {
            $category = $this->str($in, 'category');
            $category = $category === '__new'
                ? Categories::add('income', $this->str($in, 'new_category'))
                : (in_array($category, Categories::all('income'), true) ? $category : '');
            IncomePlan::create(['kind' => $kind, 'source' => $this->str($in, 'source'), 'category' => $category,
                'amount' => (float) $in['amount'], 'from_month' => $from, 'to_month' => $to, 'note' => $this->str($in, 'note')]);

            return $this->saved($this->text($request, 'added', ['kind' => (string) (config('site.income_kinds')[$kind] ?? $kind)]));
        });
    }

    /**
     * Remove a line from the income plan.
     *
     * @param ValidateIncomePlanIncomeStore $request
     * @return JsonResponse
     */
    public function delete(ValidateIncomePlanIncomeStore $request): JsonResponse
    {
        $id = (int) $request->validated()['id'];

        return $this->transaction('Income_plan_delete_error', function () use ($id, $request): JsonResponse {
            IncomePlan::owned()->whereKey($id)->delete();

            return $this->saved($this->text($request, 'deleted'));
        });
    }
}
