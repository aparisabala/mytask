<?php

namespace App\Http\Controllers\Site\Actions;

use App\Exceptions\Site\UserError;
use App\Http\Controllers\Site\SiteController;
use App\Services\Site\Categories;
use App\Support\Site\Input;
use App\Support\Site\Owner;

/** Money: income and cost entries, the income plan, accounts and balances, transfers. */
class MoneyActions extends SiteController
{
    public function addEntry()
    {
        [$kind, $cat] = Categories::fromInput('cat', 'new_cat'); // a type from the list, or a new one of your own
        Owner::insert('entries', ['d' => Input::date(), 'kind' => $kind, 'category' => $cat, 'amount' => Input::num('amount', 0.01),
            'note' => Input::str('note', 200), 'account_id' => Input::account()]);

        return $this->done(($kind === 'income' ? 'Income' : 'Expense').' added.');
    }

    /** Settings → Types: add one of your own income or cost types. */
    public function addCategory()
    {
        $kind = Input::raw('kind');
        $name = Categories::add($kind, Input::raw('name'));

        return $this->done("“{$name}” is now in your ".strtolower(Categories::KINDS[$kind] ?? '').' types.');
    }

    /** Settings → Types: remove one of your own types (entries using it keep it). */
    public function deleteCategory()
    {
        $kind = Input::raw('kind');
        $name = Input::raw('name');
        if (! isset(Categories::KINDS[$kind]) || ! in_array($name, Categories::custom($kind), true)) {
            throw new UserError('Only types you added yourself can be removed.');
        }
        Categories::remove($kind, $name);

        return $this->done("“{$name}” removed. Entries that use it keep it.");
    }

    public function deleteEntry()
    {
        Owner::table('entries')->where('id', Input::id())->delete();

        return $this->done('Entry deleted.');
    }

    public function addPlannedIncome()
    {
        $kinds = config('site.income_kinds');
        $kind = Input::raw('kind');
        if (! isset($kinds[$kind])) {
            throw new UserError('Choose fixed, extra or future income.');
        }
        $from = Input::month('from_month');
        $to = $kind === 'extra' ? null : Input::month('to_month', false);
        if ($to !== null && $to < $from) {
            throw new UserError('“Until” must be the same as or after “From”.');
        }
        $cat = Input::raw('category');
        $cat = $cat === '__new' ? Categories::add('income', Input::raw('new_category')) : (in_array($cat, Categories::all('income'), true) ? $cat : '');
        Owner::insert('income_plan', ['kind' => $kind, 'source' => Input::str('source', 100, true),
            'category' => $cat, 'amount' => Input::num('amount', 0.01),
            'from_month' => $from, 'to_month' => $to, 'note' => Input::str('note', 200)]);

        return $this->done($kinds[$kind].' income added to the plan.');
    }

    public function deletePlannedIncome()
    {
        Owner::table('income_plan')->where('id', Input::id())->delete();

        return $this->done('Removed from the income plan.');
    }

    public function addAccount()
    {
        $kind = Input::raw('kind') ?: 'bank';
        if (! isset(config('site.account_kinds')[$kind])) {
            $kind = 'other';
        }
        $id = Owner::insertGetId('accounts', ['name' => Input::str('name', 60, true), 'kind' => $kind,
            'sort' => (int) Owner::table('accounts')->max('sort') + 1]);
        $amount = Input::num('amount', -1e12, 1e12, false);
        if ($amount !== null) {
            Owner::insert('account_balances', ['account_id' => $id, 'd' => Input::date(), 'amount' => $amount, 'note' => 'Starting balance']);
        }

        return $this->done('Account added.');
    }

    public function setBalance()
    {
        $id = Input::account('id') ?? throw new UserError('Choose an account.');
        Owner::insert('account_balances', ['account_id' => $id, 'd' => Input::date(), 'amount' => Input::num('amount', -1e12, 1e12), 'note' => Input::str('note', 200)]);

        return $this->done('Balance updated.');
    }

    public function updateAccount()
    {
        $id = Input::account('id') ?? throw new UserError('Choose an account.');
        $kind = Input::raw('kind') ?: 'bank';
        Owner::table('accounts')->where('id', $id)->update(['name' => Input::str('name', 60, true), 'kind' => isset(config('site.account_kinds')[$kind]) ? $kind : 'other']);

        return $this->done('Account saved.');
    }

    public function deleteAccount()
    {
        Owner::table('accounts')->where('id', Input::id())->delete();

        return $this->done('Account removed. Its income, costs and payments are kept, just without an account.');
    }

    public function addTransfer()
    {
        $from = Input::account('from_id');
        $to = Input::account('to_id');
        if (! $from || ! $to) {
            throw new UserError('Choose both accounts.');
        }
        if ($from === $to) {
            throw new UserError('Choose two different accounts.');
        }
        Owner::insert('transfers', ['d' => Input::date(), 'from_id' => $from, 'to_id' => $to, 'amount' => Input::num('amount', 0.01), 'note' => Input::str('note', 200)]);

        return $this->done('Transfer recorded.');
    }

    public function deleteTransfer()
    {
        Owner::table('transfers')->where('id', Input::id())->delete();

        return $this->done('Transfer deleted.');
    }
}
