<?php

declare(strict_types=1);

namespace App\Http\Controllers\Site\Money\Entry\Form\Store;

use App\Http\Controllers\Controller;
use App\Http\Requests\Site\Money\Entry\Form\Store\ValidateEntryEntryStore;
use App\Repositories\Site\Money\Entry\Form\Store\IEntryEntryStoreRepository;
use App\Traits\BaseTrait;
use Illuminate\Http\JsonResponse;

/**
 * Money → income and costs: add one (from Home, Money or the + Add menu) or delete one from a list.
 * Called by PX from public/js/site/money/calls/entryEntryStore.js.
 */
class EntryEntryStoreController extends Controller
{
    use BaseTrait;

    public function __construct(private IEntryEntryStoreRepository $iEntryEntryStoreRepo)
    {
        $this->middleware(['auth:web']);
        $this->lang = 'site.money.entry.form.store';
        $this->middleware(function ($request, $next) {
            $request->merge(['lang' => $this->lang]);
            return $next($request);
        });
    }

    /**
     * Add income or a cost, of a listed type or a new type of your own.
     *
     * @param ValidateEntryEntryStore $request
     * @return JsonResponse
     */
    public function store(ValidateEntryEntryStore $request): JsonResponse
    {
        return $this->iEntryEntryStoreRepo->store($request);
    }

    /**
     * Delete an entry.
     *
     * @param ValidateEntryEntryStore $request
     * @return JsonResponse
     */
    public function delete(ValidateEntryEntryStore $request): JsonResponse
    {
        return $this->iEntryEntryStoreRepo->delete($request);
    }
}
