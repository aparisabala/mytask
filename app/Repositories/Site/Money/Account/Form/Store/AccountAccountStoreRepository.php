<?php

declare(strict_types=1);

namespace App\Repositories\Site\Money\Account\Form\Store;

use App\Http\Requests\Site\Money\Account\Form\Store\ValidateAccountAccountStore;
use App\Models\Account;
use App\Repositories\Site\SiteRepository;
use App\Support\Site\Owner;
use Illuminate\Http\JsonResponse;

/**
 * Money → Balances: accounts and what they hold. A balance is a row in account_balances (amount on a date);
 * App\Services\Site\Accounts adds what moved since the latest one.
 */
class AccountAccountStoreRepository extends SiteRepository implements IAccountAccountStoreRepository
{
    /**
     * Add an account, at the end of the list, with its starting balance when one is given.
     *
     * @param ValidateAccountAccountStore $request
     * @return JsonResponse
     */
    public function store(ValidateAccountAccountStore $request): JsonResponse
    {
        $in = $request->validated();
        $amount = $this->num($in, 'amount');

        return $this->transaction('Account_store_error', function () use ($in, $amount, $request): JsonResponse {
            $account = Account::create(['name' => $this->str($in, 'name'), 'kind' => $this->kind($in),
                'sort' => (int) Account::owned()->max('sort') + 1]);
            if ($amount !== null) {
                Owner::insert('account_balances', ['account_id' => (int) $account->id, 'd' => (string) $in['d'],
                    'amount' => $amount, 'note' => $this->text($request, 'starting_balance')]);
            }

            return $this->saved($this->text($request, 'added'));
        });
    }

    /**
     * Record what an account holds on a date.
     *
     * @param ValidateAccountAccountStore $request
     * @return JsonResponse
     */
    public function balance(ValidateAccountAccountStore $request): JsonResponse
    {
        $in = $request->validated();

        return $this->transaction('Account_balance_error', function () use ($in, $request): JsonResponse {
            Owner::insert('account_balances', ['account_id' => (int) $in['id'], 'd' => (string) $in['d'],
                'amount' => (float) $in['amount'], 'note' => $this->str($in, 'note')]);

            return $this->saved($this->text($request, 'balance_set'));
        });
    }

    /**
     * Rename an account or change its kind.
     *
     * @param ValidateAccountAccountStore $request
     * @return JsonResponse
     */
    public function update(ValidateAccountAccountStore $request): JsonResponse
    {
        $in = $request->validated();

        return $this->transaction('Account_update_error', function () use ($in, $request): JsonResponse {
            Account::owned()->whereKey((int) $in['id'])->update(['name' => $this->str($in, 'name'), 'kind' => $this->kind($in)]);

            return $this->saved($this->text($request, 'updated'));
        });
    }

    /**
     * Remove an account. Its balances and transfers go with it; income, costs and payments keep their amounts
     * without an account (the database sets their account_id to null).
     *
     * @param ValidateAccountAccountStore $request
     * @return JsonResponse
     */
    public function delete(ValidateAccountAccountStore $request): JsonResponse
    {
        $id = (int) $request->validated()['id'];

        return $this->transaction('Account_delete_error', function () use ($id, $request): JsonResponse {
            Account::owned()->whereKey($id)->delete();

            return $this->saved($this->text($request, 'deleted'));
        });
    }

    /**
     * The kind chosen (bank when none); anything not in config('site.account_kinds') is "other".
     *
     * @param array<string, mixed> $in
     */
    private function kind(array $in): string
    {
        $kind = $this->str($in, 'kind') ?: 'bank';

        return isset(config('site.account_kinds')[$kind]) ? $kind : 'other';
    }
}
