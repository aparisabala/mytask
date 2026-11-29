<?php

declare(strict_types=1);

namespace App\Http\Requests\Site\Debts\Lent\Form\Store;

use App\Http\Requests\Site\SiteFormRequest;

/**
 * Money you lent: who, how much, interest (% a month), when you lent it and when it should come back.
 * Messages: errors.<field> in resources/lang/en/site/debts/lent/form/store/index.php.
 */
class ValidateLendingLentStore extends SiteFormRequest
{
    protected const LANG = 'site.debts.lent.form.store';

    /**
     * The rules of the action being called.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return match ($this->action()) {
            'store' => [
                'borrower' => ['required', 'string', 'max:100'],
                'amount' => ['required', 'numeric', 'min:0.01'],
                'rate' => ['nullable', 'numeric', 'between:0,100'],
                'lent_on' => ['required', 'date_format:Y-m-d'],
                'due' => ['required', 'date_format:Y-m-d', 'after_or_equal:lent_on'],
                'account_id' => $this->account(),
                'note' => ['nullable', 'string', 'max:200'],
            ],
            'returned' => ['id' => ['required', 'integer', 'min:1'], 'd' => ['required', 'date_format:Y-m-d'], 'amount' => ['required', 'numeric', 'min:0.01'], 'account_id' => $this->account()],
            'due' => ['id' => ['required', 'integer', 'min:1'], 'due' => ['required', 'date_format:Y-m-d']],
            'delete' => ['id' => ['required', 'integer', 'min:1']],
            default => [],
        };
    }
}
