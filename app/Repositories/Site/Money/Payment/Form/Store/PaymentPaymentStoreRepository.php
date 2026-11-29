<?php

declare(strict_types=1);

namespace App\Repositories\Site\Money\Payment\Form\Store;

use App\Http\Requests\Site\Money\Payment\Form\Store\ValidatePaymentPaymentStore;
use App\Models\Loan;
use App\Models\Payment;
use App\Repositories\Site\SiteRepository;
use App\Support\Site\Owner;
use App\Support\Site\SiteDb;
use Illuminate\Http\JsonResponse;

/**
 * Money → Payments due. Each payment repeats once, monthly or yearly from its first due date; a due date that
 * was paid has a row in payment_done (App\Services\Site\Payments works out the schedule and the reminders).
 */
class PaymentPaymentStoreRepository extends SiteRepository implements IPaymentPaymentStoreRepository
{
    /**
     * Add a payment date. A debt that isn't the user's is ignored.
     *
     * @param ValidatePaymentPaymentStore $request
     * @return JsonResponse
     */
    public function store(ValidatePaymentPaymentStore $request): JsonResponse
    {
        $in = $request->validated();
        $loanId = (int) ($in['loan_id'] ?? 0);
        if ($loanId > 0 && ! Loan::owned()->whereKey($loanId)->exists()) {
            $loanId = 0;
        }

        return $this->transaction('Payment_store_error', function () use ($in, $loanId, $request): JsonResponse {
            Payment::create(['title' => $this->str($in, 'title'), 'amount' => $this->num($in, 'amount'), 'due' => (string) $in['due'],
                'repeat_kind' => $this->str($in, 'repeat_kind') ?: 'once', 'remind_days' => (int) $in['remind_days'],
                'loan_id' => $loanId > 0 ? $loanId : null, 'note' => $this->str($in, 'note')]);

            return $this->saved($this->text($request, 'added'));
        });
    }

    /**
     * Mark one due date paid, or with undo not paid. A payment for a debt reminds the user to record it there
     * too, since only a record on the debt lowers its balance.
     *
     * @param ValidatePaymentPaymentStore $request
     * @return JsonResponse
     */
    public function paid(ValidatePaymentPaymentStore $request): JsonResponse
    {
        $in = $request->validated();
        $id = (int) $in['id'];
        $due = (string) $in['due'];
        $undo = $this->str($in, 'undo') === '1';

        return $this->transaction('Payment_paid_error', function () use ($id, $due, $undo, $request): JsonResponse {
            if ($undo) {
                SiteDb::delete('DELETE FROM payment_done WHERE user_id = ? AND payment_id = ? AND due = ?', [Owner::id(), $id, $due]);

                return $this->saved($this->text($request, 'unpaid'));
            }
            SiteDb::insert('INSERT IGNORE INTO payment_done(user_id, payment_id, due, paid_at) VALUES (?, ?, ?, NOW())', [Owner::id(), $id, $due]);
            $forDebt = Payment::owned()->whereKey($id)->whereNotNull('loan_id')->exists();

            return $this->saved($this->text($request, $forDebt ? 'paid_debt' : 'paid'));
        });
    }

    /**
     * Remove a payment date (its paid dates and reminders go with it).
     *
     * @param ValidatePaymentPaymentStore $request
     * @return JsonResponse
     */
    public function delete(ValidatePaymentPaymentStore $request): JsonResponse
    {
        $id = (int) $request->validated()['id'];

        return $this->transaction('Payment_delete_error', function () use ($id, $request): JsonResponse {
            Payment::owned()->whereKey($id)->delete();

            return $this->saved($this->text($request, 'deleted'));
        });
    }
}
