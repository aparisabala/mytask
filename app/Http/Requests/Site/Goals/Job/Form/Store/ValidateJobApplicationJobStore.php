<?php

declare(strict_types=1);

namespace App\Http\Requests\Site\Goals\Job\Form\Store;

use App\Http\Requests\Site\SiteFormRequest;

/**
 * Applications: date, company, role, channel, status, rate and next step; or a new status for one.
 * Messages: errors.<field> in resources/lang/en/site/goals/job/form/store/index.php.
 */
class ValidateJobApplicationJobStore extends SiteFormRequest
{
    protected const LANG = 'site.goals.job.form.store';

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
                'company' => ['required', 'string', 'max:120'],
                'role' => ['nullable', 'string', 'max:120'],
                'channel' => ['nullable', 'string', 'max:60'],
                'status' => ['nullable', 'string', 'max:20'],
                'rate' => ['nullable', 'numeric', 'min:0'],
                'next_step' => ['nullable', 'string', 'max:200'],
            ],
            'status' => ['id' => ['required', 'integer', 'min:1'], 'status' => ['required', 'in:'.implode(',', array_keys((array) config('site.job_statuses')))]],
            'delete' => ['id' => ['required', 'integer', 'min:1']],
            default => [],
        };
    }
}
