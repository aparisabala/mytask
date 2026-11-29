<?php

declare(strict_types=1);

namespace App\Repositories\Site\Debts\Lent\Form\Store;

use App\Http\Requests\Site\Debts\Lent\Form\Store\ValidateLendingLentStore;
use App\Models\Entry;
use App\Models\Lending;
use App\Repositories\Site\SiteRepository;
use Illuminate\Http\JsonResponse;

/**
 * Debts → Money you lent. Until it comes back, the expected return counts in the debt-free date; when it comes
 * back it is added to the month's income.
 */
class LendingLentStoreRepository extends SiteRepository implements ILendingLentStoreRepository
{
    /**
     * Add money you lent (the return date is checked by the form request).
     *
     * @param ValidateLendingLentStore $request
     * @return JsonResponse
     */
    public function store(ValidateLendingLentStore $request): JsonResponse
    {
        $in = $request->validated();

        return $this->transaction('Lending_store_error', function () use ($in, $request): JsonResponse {
            Lending::create(['borrower' => $this->str($in, 'borrower'), 'amount' => (float) $in['amount'], 'rate' => $this->num($in, 'rate') ?? 0.0,
                'lent_on' => (string) $in['lent_on'], 'due' => (string) $in['due'],
                'account_id' => $this->num($in, 'account_id') === null ? null : (int) $in['account_id'], 'note' => $this->str($in, 'note')]);

            return $this->saved($this->text($request, 'added'));
        });
    }

    /**
     * Mark it returned: what came back is saved on the lending and added as income ("Money returned to me").
     *
     * @param ValidateLendingLentStore $request
     * @return JsonResponse
     */
    public function returned(ValidateLendingLentStore $request): JsonResponse
    {
        $in = $request->validated();
        $lending = Lending::owned()->whereKey((int) $in['id'])->whereNull('returned_on')->first();
        if ($lending === null) {
            return $this->refused($this->text($request, 'errors.returned'));
        }
        $d = (string) $in['d'];
        $amount = (float) $in['amount'];

        return $this->transaction('Lending_returned_error', function () use ($in, $lending, $d, $amount, $request): JsonResponse {
            $lending->update(['returned_on' => $d, 'returned_amount' => $amount]);
            Entry::create(['d' => $d, 'kind' => 'income', 'category' => 'Money returned to me', 'amount' => $amount,
                'note' => $this->text($request, 'income_note', ['name' => (string) $lending->borrower]),
                'account_id' => $this->num($in, 'account_id') === null ? null : (int) $in['account_id']]);

            return $this->saved($this->text($request, 'returned'));
        });
    }

    /**
     * Change the date you expect it back (not before the day you lent it).
     *
     * @param ValidateLendingLentStore $request
     * @return JsonResponse
     */
    public function due(ValidateLendingLentStore $request): JsonResponse
    {
        $in = $request->validated();
        $lending = Lending::owned()->find((int) $in['id']);
        if ($lending === null) {
            return $this->refused($this->text($request, 'errors.not_found'));
        }
        $due = (string) $in['due'];
        if ($due < (string) $lending->lent_on) {
            return $this->refused($this->text($request, 'errors.due'));
        }

        return $this->transaction('Lending_due_error', function () use ($lending, $due, $request): JsonResponse {
            $lending->update(['due' => $due]);

            return $this->saved($this->text($request, 'due_changed', ['date' => date('j M Y', (int) strtotime($due))]));
        });
    }

    /**
     * Remove money you lent.
     *
     * @param ValidateLendingLentStore $request
     * @return JsonResponse
     */
    public function delete(ValidateLendingLentStore $request): JsonResponse
    {
        $id = (int) $request->validated()['id'];

        return $this->transaction('Lending_delete_error', function () use ($id, $request): JsonResponse {
            Lending::owned()->whereKey($id)->delete();

            return $this->saved($this->text($request, 'deleted'));
        });
    }
}
