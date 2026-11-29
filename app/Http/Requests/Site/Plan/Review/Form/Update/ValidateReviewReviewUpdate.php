<?php

declare(strict_types=1);

namespace App\Http\Requests\Site\Plan\Review\Form\Update;

use App\Http\Requests\Site\SiteFormRequest;

/**
 * Month review: the plan month (1 to 36), a note and an optional mood from 1 to 5.
 * Messages: errors.<field> in resources/lang/en/site/plan/review/form/update/index.php.
 */
class ValidateReviewReviewUpdate extends SiteFormRequest
{
    protected const LANG = 'site.plan.review.form.update';

    /**
     * The rules of the action being called.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return match ($this->action()) {
            'update' => ['m' => ['required', 'integer', 'between:1,36'], 'note' => ['nullable', 'string', 'max:4000'], 'mood' => ['nullable', 'integer', 'between:1,5']],
            default => [],
        };
    }
}
