<?php

declare(strict_types=1);

namespace App\Http\Requests\Site\Debts\Loan\Form\Store;

use App\Http\Requests\Site\SiteFormRequest;

/**
 * Debts: lender, amount borrowed, monthly interest rate (%), the day it started, and an account the money went into.
 * Messages: errors.<field> in resources/lang/en/site/debts/loan/form/store/index.php.
 */
class ValidateLoanLoanStore extends SiteFormRequest
{
    protected const LANG = 'site.debts.loan.form.store';

    /**
     * The rules of the action being called.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return match ($this->action()) {
            'store' => [
                'lender' => ['required', 'string', 'max:100'],
                'principal' => ['required', 'numeric', 'min:0'],
                'rate' => ['required', 'numeric', 'between:0,100'],
                'opened' => ['required', 'date_format:Y-m-d'],
                'account_id' => $this->account(),
                'relationship' => ['nullable', 'string', 'max:100'],
                'notes' => ['nullable', 'string', 'max:1000'],
                'compounds' => ['nullable', 'in:1'],
            ],
            'update' => [
                'id' => ['required', 'integer', $this->own('loans')],
                'lender' => ['required', 'string', 'max:100'],
                'rate' => ['required', 'numeric', 'between:0,100'],
                'account_id' => $this->account(),
                'relationship' => ['nullable', 'string', 'max:100'],
                'notes' => ['nullable', 'string', 'max:1000'],
                'compounds' => ['nullable', 'in:1'],
            ],
            'delete' => ['id' => ['required', 'integer', 'min:1']],
            default => [],
        };
    }
}
