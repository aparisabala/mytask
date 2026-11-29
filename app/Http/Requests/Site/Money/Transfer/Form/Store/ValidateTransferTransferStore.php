<?php

declare(strict_types=1);

namespace App\Http\Requests\Site\Money\Transfer\Form\Store;

use App\Http\Requests\Site\SiteFormRequest;

/**
 * Transfers: two different accounts of yours, the amount and the date.
 * Messages: errors.<field> in resources/lang/en/site/money/transfer/form/store/index.php.
 */
class ValidateTransferTransferStore extends SiteFormRequest
{
    protected const LANG = 'site.money.transfer.form.store';

    /**
     * The rules of the action being called.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return match ($this->action()) {
            'store' => [
                'd' => ['required', 'date_format:Y-m-d'],
                'from_id' => ['required', ...array_slice($this->account(), 1)],
                'to_id' => ['required', 'different:from_id', ...array_slice($this->account(), 1)],
                'amount' => ['required', 'numeric', 'min:0.01'],
                'note' => ['nullable', 'string', 'max:200'],
            ],
            'delete' => ['id' => ['required', 'integer', 'min:1']],
            default => [],
        };
    }

    /**
     * The same account twice has its own message.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['to_id.different' => (string) $this->line('errors.different')] + parent::messages();
    }
}
