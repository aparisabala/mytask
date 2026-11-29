<?php

declare(strict_types=1);

namespace App\Repositories\Site\Debts\Simulator\Form\Update;

use App\Http\Requests\Site\Debts\Simulator\Form\Update\ValidateSettingSimulatorUpdate;
use Illuminate\Http\JsonResponse;

interface ISettingSimulatorUpdateRepository
{
    public function update(ValidateSettingSimulatorUpdate $request): JsonResponse;
}
