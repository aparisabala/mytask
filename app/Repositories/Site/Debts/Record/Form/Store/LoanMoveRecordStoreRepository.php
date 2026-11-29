<?php

declare(strict_types=1);

namespace App\Repositories\Site\Debts\Record\Form\Store;

use App\Exceptions\Site\UserError;
use App\Http\Requests\Site\Debts\Record\Form\Store\ValidateLoanMoveRecordStore;
use App\Models\Loan;
use App\Models\LoanMove;
use App\Repositories\Site\SiteRepository;
use App\Services\Site\Loans;
use Illuminate\Http\JsonResponse;

/**
 * Debts → records: a payment lowers a debt (its interest part pays the month's interest first), an addition
 * ("charge") raises it. Records change the unpaid interest of later months, so App\Services\Site\Loans::applyInterest
 * runs again from the record's date.
 */
class LoanMoveRecordStoreRepository extends SiteRepository implements ILoanMoveRecordStoreRepository
{
    /**
     * Record a payment on, or an addition to, one debt.
     *
     * @param ValidateLoanMoveRecordStore $request
     * @return JsonResponse
     */
    public function store(ValidateLoanMoveRecordStore $request): JsonResponse
    {
        $in = $request->validated();
        $kind = $this->str($in, 'kind') === 'charge' ? 'charge' : 'payment';
        $amount = (float) $in['amount'];
        $interest = $kind === 'payment' ? ($this->num($in, 'interest') ?? 0.0) : 0.0;
        if ($interest > $amount) {
            return $this->fieldError('interest', $this->text($request, 'errors.interest_over'));
        }
        $loanId = (int) $in['loan_id'];
        $d = (string) $in['d'];

        return $this->transaction('Loan_move_store_error', function () use ($in, $kind, $amount, $interest, $loanId, $d, $request): JsonResponse {
            LoanMove::create(['loan_id' => $loanId, 'd' => $d, 'kind' => $kind, 'amount' => $amount, 'interest' => $interest,
                'note' => $this->str($in, 'note'),
                'account_id' => ($kind === 'payment' && $this->num($in, 'account_id') !== null) ? (int) $in['account_id'] : null]);
            Loans::applyInterest($loanId, $d);

            return $this->saved($this->text($request, $kind === 'payment' ? 'payment_added' : 'charge_added'));
        });
    }

    /**
     * "Record payments": one row per debt with what was paid (paid_<id>), its interest part (int_<id>; empty means
     * the month's interest, at most the payment) and anything added (add_<id>). Any bad row saves nothing.
     *
     * @param ValidateLoanMoveRecordStore $request
     * @return JsonResponse
     */
    public function sheet(ValidateLoanMoveRecordStore $request): JsonResponse
    {
        $in = $request->validated();
        $d = (string) $in['d'];
        $note = $this->str($in, 'note');
        $accountId = $this->num($in, 'account_id') === null ? null : (int) $in['account_id'];

        // A row's amount: empty, or a number of 0 or more.
        $amount = function (string $field, string $what, string $lender) use ($request): ?float {
            $raw = trim((string) $request->input($field, ''));
            if ($raw === '') {
                return null;
            }
            if (! is_numeric($raw) || (float) $raw < 0) {
                throw new UserError($this->text($request, 'errors.row_number', ['lender' => $lender, 'what' => $this->text($request, 'what.'.$what)]));
            }

            return (float) $raw;
        };

        return $this->transaction('Loan_move_sheet_error', function () use ($d, $note, $accountId, $amount, $request): JsonResponse {
            $saved = 0;
            $balance = array_column(Loans::withBalance($d), 'balance', 'id');
            foreach (Loan::owned()->orderBy('id')->get() as $loan) {
                $id = (int) $loan->id;
                $lender = (string) $loan->lender;
                $paid = $amount("paid_$id", 'payment', $lender);
                $interest = $amount("int_$id", 'interest', $lender);
                $added = $amount("add_$id", 'added', $lender);
                if (($paid > 0 || $interest > 0 || $added > 0) && ! isset($balance[$id])) {
                    throw new UserError($this->text($request, 'errors.row_before', ['lender' => $lender, 'date' => (string) $loan->opened]));
                }
                if ($paid > 0) {
                    $interest ??= min($paid, round(max(0, (float) $balance[$id]) * (float) $loan->rate / 100, 2));
                    if ($interest > $paid) {
                        throw new UserError($this->text($request, 'errors.row_interest', ['lender' => $lender]));
                    }
                    LoanMove::create(['loan_id' => $id, 'd' => $d, 'kind' => 'payment', 'amount' => $paid, 'interest' => $interest,
                        'note' => $note, 'account_id' => $accountId]);
                    $saved++;
                } elseif ($interest > 0) {
                    throw new UserError($this->text($request, 'errors.row_no_payment', ['lender' => $lender]));
                }
                if ($added > 0) {
                    LoanMove::create(['loan_id' => $id, 'd' => $d, 'kind' => 'charge', 'amount' => $added, 'interest' => 0, 'note' => $note]);
                    $saved++;
                }
            }
            if ($saved === 0) {
                throw new UserError($this->text($request, 'errors.nothing'));
            }
            Loans::applyInterest(null, $d); // a payment in a finished month changes that month's unpaid interest

            return $this->saved($this->text($request, 'sheet_saved', ['count' => $saved], $saved));
        });
    }

    /**
     * Delete a record. Unpaid interest that was added automatically can't be deleted by hand.
     *
     * @param ValidateLoanMoveRecordStore $request
     * @return JsonResponse
     */
    public function delete(ValidateLoanMoveRecordStore $request): JsonResponse
    {
        $move = LoanMove::owned()->find((int) $request->validated()['id']);
        if ($move === null) {
            return $this->saved($this->text($request, 'already_deleted'));
        }
        if ($move->auto) {
            return $this->refused($this->text($request, 'errors.auto'));
        }

        return $this->transaction('Loan_move_delete_error', function () use ($move, $request): JsonResponse {
            $loanId = (int) $move->loan_id;
            $d = (string) $move->d;
            $move->delete();
            Loans::applyInterest($loanId, $d);

            return $this->saved($this->text($request, 'deleted'));
        });
    }
}
