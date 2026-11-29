<?php

declare(strict_types=1);

namespace App\Repositories\Site\Settings\Plan\Form\Update;

use App\Http\Requests\Site\Settings\Plan\Form\Update\ValidateSettingPlanUpdate;
use Illuminate\Http\JsonResponse;

interface ISettingPlanUpdateRepository
{
    public function update(ValidateSettingPlanUpdate $request): JsonResponse;
}
