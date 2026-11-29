<?php

declare(strict_types=1);

namespace App\Repositories\Site\Money\Entry\Form\Store;

use App\Http\Requests\Site\Money\Entry\Form\Store\ValidateEntryEntryStore;
use App\Models\Entry;
use App\Repositories\Site\SiteRepository;
use App\Services\Site\Categories;
use Illuminate\Http\JsonResponse;

/**
 * Income and costs. The type comes from the lists in App\Services\Site\Categories, or is a new type of the
 * user's own, which is saved there for next time.
 */
class EntryEntryStoreRepository extends SiteRepository implements IEntryEntryStoreRepository
{
    /**
     * Add income or a cost.
     *
     * @param ValidateEntryEntryStore $request
     * @return JsonResponse
     */
    public function store(ValidateEntryEntryStore $request): JsonResponse
    {
        $in = $request->validated();

        return $this->transaction('Entry_store_error', function () use ($in, $request): JsonResponse {
            [$kind, $category] = Categories::fromInput('cat', 'new_cat'); // an unknown type is refused (UserError)
            Entry::create(['d' => (string) $in['d'], 'kind' => $kind, 'category' => $category, 'amount' => (float) $in['amount'],
                'note' => $this->str($in, 'note'), 'account_id' => $this->num($in, 'account_id') === null ? null : (int) $in['account_id']]);

            return $this->saved($this->text($request, $kind === 'income' ? 'income_added' : 'expense_added'));
        });
    }

    /**
     * Delete an entry.
     *
     * @param ValidateEntryEntryStore $request
     * @return JsonResponse
     */
    public function delete(ValidateEntryEntryStore $request): JsonResponse
    {
        $id = (int) $request->validated()['id'];

        return $this->transaction('Entry_delete_error', function () use ($id, $request): JsonResponse {
            Entry::owned()->whereKey($id)->delete();

            return $this->saved($this->text($request, 'deleted'));
        });
    }
}
