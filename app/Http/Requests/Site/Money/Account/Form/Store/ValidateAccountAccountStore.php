<?php

declare(strict_types=1);

namespace App\Http\Requests\Site\Money\Account\Form\Store;

use App\Http\Requests\Site\SiteFormRequest;

/**
 * Accounts: name and kind; a balance (amount on date d) to start with or to set.
 * Messages: errors.<field> in resources/lang/en/site/money/account/form/store/index.php.
 */
class ValidateAccountAccountStore extends SiteFormRequest
{
    protected const LANG = 'site.money.account.form.store';

    /**
     * The rules of the action being called.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return match ($this->action()) {
            'store' => [
                'name' => ['required', 'string', 'max:60'],
                'kind' => ['nullable', 'string', 'max:10'],
                'amount' => ['nullable', 'numeric', 'between:-1000000000000,1000000000000'],
                'd' => ['required', 'date_format:Y-m-d'],
            ],
            'balance' => [
                'id' => ['required', ...array_slice($this->account(), 1)],
                'd' => ['required', 'date_format:Y-m-d'],
                'amount' => ['required', 'numeric', 'between:-1000000000000,1000000000000'],
                'note' => ['nullable', 'string', 'max:200'],
            ],
            'update' => [
                'id' => ['required', ...array_slice($this->account(), 1)],
                'name' => ['required', 'string', 'max:60'],
                'kind' => ['nullable', 'string', 'max:10'],
            ],
            'delete' => ['id' => ['required', 'integer', 'min:1']],
            default => [],
        };
    }
}
