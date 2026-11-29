<?php

declare(strict_types=1);

namespace App\Http\Requests\Site\Money\Entry\Form\Store;

use App\Http\Requests\Site\SiteFormRequest;

/**
 * Income and costs. cat is "income|Type" or "expense|Type" ("…|__new" with new_cat for a new type); it is checked against the type lists by App\Services\Site\Categories.
 * Messages: errors.<field> in resources/lang/en/site/money/entry/form/store/index.php.
 */
class ValidateEntryEntryStore extends SiteFormRequest
{
    protected const LANG = 'site.money.entry.form.store';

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
                'cat' => ['required', 'string', 'max:80'],
                'new_cat' => ['nullable', 'string', 'max:60'],
                'amount' => ['required', 'numeric', 'min:0.01'],
                'note' => ['nullable', 'string', 'max:200'],
                'account_id' => $this->account(),
            ],
            'delete' => ['id' => ['required', 'integer', 'min:1']],
            default => [],
        };
    }
}
