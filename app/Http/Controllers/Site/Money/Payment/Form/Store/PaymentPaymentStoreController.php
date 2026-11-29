<?php

declare(strict_types=1);

namespace App\Http\Controllers\Site\Money\Payment\Form\Store;

use App\Http\Controllers\Controller;
use App\Http\Requests\Site\Money\Payment\Form\Store\ValidatePaymentPaymentStore;
use App\Repositories\Site\Money\Payment\Form\Store\IPaymentPaymentStoreRepository;
use App\Traits\BaseTrait;
use Illuminate\Http\JsonResponse;

/**
 * Money → Payments due: dates to pay something by, with an email reminder (site.sections.payments).
 * Called by PX from public/js/site/money/calls/paymentPaymentStore.js.
 */
class PaymentPaymentStoreController extends Controller
{
    use BaseTrait;

    public function __construct(private IPaymentPaymentStoreRepository $iPaymentPaymentStoreRepo)
    {
        $this->middleware(['auth:web']);
        $this->lang = 'site.money.payment.form.store';
        $this->middleware(function ($request, $next) {
            $request->merge(['lang' => $this->lang]);
            return $next($request);
        });
    }

    /**
     * Add a payment date.
     *
     * @param ValidatePaymentPaymentStore $request
     * @return JsonResponse
     */
    public function store(ValidatePaymentPaymentStore $request): JsonResponse
    {
        return $this->iPaymentPaymentStoreRepo->store($request);
    }

    /**
     * Mark one due date paid, or (undo) not paid.
     *
     * @param ValidatePaymentPaymentStore $request
     * @return JsonResponse
     */
    public function paid(ValidatePaymentPaymentStore $request): JsonResponse
    {
        return $this->iPaymentPaymentStoreRepo->paid($request);
    }

    /**
     * Remove a payment date and its history.
     *
     * @param ValidatePaymentPaymentStore $request
     * @return JsonResponse
     */
    public function delete(ValidatePaymentPaymentStore $request): JsonResponse
    {
        return $this->iPaymentPaymentStoreRepo->delete($request);
    }
}
