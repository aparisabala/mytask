<?php

declare(strict_types=1);

namespace App\Repositories\Site\Money\Transfer\Form\Store;

use App\Http\Requests\Site\Money\Transfer\Form\Store\ValidateTransferTransferStore;
use App\Models\Transfer;
use App\Repositories\Site\SiteRepository;
use Illuminate\Http\JsonResponse;

/**
 * Money → Balances → Move money: a transfer lowers one account's balance and raises the other's, and is not
 * income or a cost.
 */
class TransferTransferStoreRepository extends SiteRepository implements ITransferTransferStoreRepository
{
    /**
     * Record money moved between two of the user's accounts (both checked by the form request).
     *
     * @param ValidateTransferTransferStore $request
     * @return JsonResponse
     */
    public function store(ValidateTransferTransferStore $request): JsonResponse
    {
        $in = $request->validated();

        return $this->transaction('Transfer_store_error', function () use ($in, $request): JsonResponse {
            Transfer::create(['d' => (string) $in['d'], 'from_id' => (int) $in['from_id'], 'to_id' => (int) $in['to_id'],
                'amount' => (float) $in['amount'], 'note' => $this->str($in, 'note')]);

            return $this->saved($this->text($request, 'added'));
        });
    }

    /**
     * Delete a transfer.
     *
     * @param ValidateTransferTransferStore $request
     * @return JsonResponse
     */
    public function delete(ValidateTransferTransferStore $request): JsonResponse
    {
        $id = (int) $request->validated()['id'];

        return $this->transaction('Transfer_delete_error', function () use ($id, $request): JsonResponse {
            Transfer::owned()->whereKey($id)->delete();

            return $this->saved($this->text($request, 'deleted'));
        });
    }
}
