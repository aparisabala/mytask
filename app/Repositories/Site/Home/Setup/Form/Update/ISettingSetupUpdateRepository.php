<?php

declare(strict_types=1);

namespace App\Repositories\Site\Home\Setup\Form\Update;

use App\Http\Requests\Site\Home\Setup\Form\Update\ValidateSettingSetupUpdate;
use Illuminate\Http\JsonResponse;

interface ISettingSetupUpdateRepository
{
    public function update(ValidateSettingSetupUpdate $request): JsonResponse;
}
