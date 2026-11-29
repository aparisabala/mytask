<?php

declare(strict_types=1);

namespace App\Http\Requests\Site\Money\Payment\Form\Store;

use App\Http\Requests\Site\SiteFormRequest;

/**
 * Payment dates: what, amount, first due date, how often, days of notice, and an optional debt it is for.
 * Messages: errors.<field> in resources/lang/en/site/money/payment/form/store/index.php.
 */
class ValidatePaymentPaymentStore extends SiteFormRequest
{
    protected const LANG = 'site.money.payment.form.store';

    /**
     * The rules of the action being called.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return match ($this->action()) {
            'store' => [
                'title' => ['required', 'string', 'max:100'],
                'amount' => ['nullable', 'numeric', 'min:0.01'],
                'due' => ['required', 'date_format:Y-m-d'],
                'repeat_kind' => ['nullable', 'in:'.implode(',', array_keys((array) config('site.pay_repeats')))],
                'remind_days' => ['required', 'integer', 'between:0,60'],
                'loan_id' => ['nullable', 'integer'],
                'note' => ['nullable', 'string', 'max:200'],
            ],
            'paid' => ['id' => ['required', 'integer', $this->own('payments')], 'due' => ['required', 'date_format:Y-m-d'], 'undo' => ['nullable', 'in:1']],
            'delete' => ['id' => ['required', 'integer', 'min:1']],
            default => [],
        };
    }
}
