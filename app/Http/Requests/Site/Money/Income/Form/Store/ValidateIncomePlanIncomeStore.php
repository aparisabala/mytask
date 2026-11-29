<?php

declare(strict_types=1);

namespace App\Http\Requests\Site\Money\Income\Form\Store;

use App\Http\Requests\Site\SiteFormRequest;

/**
 * Income plan: kind (fixed, extra, future), source, type, amount and the months it covers.
 * Messages: errors.<field> in resources/lang/en/site/money/income/form/store/index.php.
 */
class ValidateIncomePlanIncomeStore extends SiteFormRequest
{
    protected const LANG = 'site.money.income.form.store';

    /**
     * The rules of the action being called.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return match ($this->action()) {
            'store' => [
                'kind' => ['required', 'in:'.implode(',', array_keys((array) config('site.income_kinds')))],
                'source' => ['required', 'string', 'max:100'],
                'category' => ['nullable', 'string', 'max:60'],
                'new_category' => ['nullable', 'string', 'max:60'],
                'amount' => ['required', 'numeric', 'min:0.01'],
                'from_month' => ['required', 'date_format:Y-m'],
                'to_month' => ['nullable', 'date_format:Y-m'],
                'note' => ['nullable', 'string', 'max:200'],
            ],
            'delete' => ['id' => ['required', 'integer', 'min:1']],
            default => [],
        };
    }
}
