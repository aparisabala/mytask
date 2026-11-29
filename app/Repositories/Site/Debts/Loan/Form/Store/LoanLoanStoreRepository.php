<?php

declare(strict_types=1);

namespace App\Repositories\Site\Debts\Loan\Form\Store;

use App\Http\Requests\Site\Debts\Loan\Form\Store\ValidateLoanLoanStore;
use App\Models\Account;
use App\Models\Loan;
use App\Models\LoanMove;
use App\Repositories\Site\SiteRepository;
use App\Services\Site\Loans;
use Illuminate\Http\JsonResponse;

/**
 * Debts: the money the user owes. When a debt's unpaid interest adds up (compounds), the interest of each finished
 * month is added to it automatically (App\Services\Site\Loans::applyInterest), so it is run after every change.
 */
class LoanLoanStoreRepository extends SiteRepository implements ILoanLoanStoreRepository
{
    /**
     * Add a debt. Money that went into one of the user's accounts counts in that account's balance.
     *
     * @param ValidateLoanLoanStore $request
     * @return JsonResponse
     */
    public function store(ValidateLoanLoanStore $request): JsonResponse
    {
        $in = $request->validated();
        $accountId = $this->num($in, 'account_id') === null ? null : (int) $in['account_id'];

        return $this->transaction('Loan_store_error', function () use ($in, $accountId, $request): JsonResponse {
            $loan = Loan::create(['lender' => $this->str($in, 'lender'), 'principal' => (float) $in['principal'], 'rate' => (float) $in['rate'],
                'opened' => (string) $in['opened'], 'account_id' => $accountId, 'relationship' => $this->str($in, 'relationship'),
                'notes' => $this->str($in, 'notes'), 'compounds' => $this->str($in, 'compounds') === '1']);
            Loans::applyInterest((int) $loan->id);
            $into = $accountId === null ? null : Account::owned()->whereKey($accountId)->value('name');

            return $this->saved($into !== null ? $this->text($request, 'added_into', ['account' => (string) $into]) : $this->text($request, 'added'));
        });
    }

    /**
     * Change a debt's details. The account can only be changed where the form shows it (once there are accounts).
     * A debt whose interest no longer adds up loses its automatic interest records.
     *
     * @param ValidateLoanLoanStore $request
     * @return JsonResponse
     */
    public function update(ValidateLoanLoanStore $request): JsonResponse
    {
        $in = $request->validated();
        $id = (int) $in['id'];
        $compounds = $this->str($in, 'compounds') === '1';
        $changes = ['lender' => $this->str($in, 'lender'), 'rate' => (float) $in['rate'], 'relationship' => $this->str($in, 'relationship'),
            'notes' => $this->str($in, 'notes'), 'compounds' => $compounds];
        if ($request->has('account_id')) {
            $changes['account_id'] = $this->num($in, 'account_id') === null ? null : (int) $in['account_id'];
        }

        return $this->transaction('Loan_update_error', function () use ($id, $changes, $compounds, $request): JsonResponse {
            Loan::owned()->whereKey($id)->update($changes);
            if (! $compounds) {
                LoanMove::owned()->where('loan_id', $id)->where('auto', 1)->delete();
            }
            Loans::applyInterest($id);

            return $this->saved($this->text($request, 'updated'));
        });
    }

    /**
     * Delete a debt and its records (and the payment dates' link to it).
     *
     * @param ValidateLoanLoanStore $request
     * @return JsonResponse
     */
    public function delete(ValidateLoanLoanStore $request): JsonResponse
    {
        $id = (int) $request->validated()['id'];

        return $this->transaction('Loan_delete_error', function () use ($id, $request): JsonResponse {
            Loan::owned()->whereKey($id)->delete();

            return $this->saved($this->text($request, 'deleted'));
        });
    }
}
