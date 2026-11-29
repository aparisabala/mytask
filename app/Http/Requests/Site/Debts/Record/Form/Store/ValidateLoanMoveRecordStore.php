<?php

declare(strict_types=1);

namespace App\Http\Requests\Site\Debts\Record\Form\Store;

use App\Http\Requests\Site\SiteFormRequest;

/**
 * Debt records: a payment (and its interest part) or an addition on one debt; or the "Record payments" sheet, whose paid_<id>, int_<id> and add_<id> fields are checked row by row by the repository.
 * Messages: errors.<field> in resources/lang/en/site/debts/record/form/store/index.php.
 */
class ValidateLoanMoveRecordStore extends SiteFormRequest
{
    protected const LANG = 'site.debts.record.form.store';

    /**
     * The rules of the action being called.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return match ($this->action()) {
            'store' => [
                'loan_id' => ['required', 'integer', $this->own('loans')],
                'kind' => ['nullable', 'in:payment,charge'],
                'd' => ['required', 'date_format:Y-m-d'],
                'amount' => ['required', 'numeric', 'min:0.01'],
                'interest' => ['nullable', 'numeric', 'min:0'],
                'note' => ['nullable', 'string', 'max:200'],
                'account_id' => $this->account(),
            ],
            'sheet' => ['d' => ['required', 'date_format:Y-m-d'], 'note' => ['nullable', 'string', 'max:200'], 'account_id' => $this->account()],
            'delete' => ['id' => ['required', 'integer', 'min:1']],
            default => [],
        };
    }
}
