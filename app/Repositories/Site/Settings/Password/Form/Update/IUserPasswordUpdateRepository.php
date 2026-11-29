<?php

declare(strict_types=1);

namespace App\Repositories\Site\Settings\Password\Form\Update;

use App\Http\Requests\Site\Settings\Password\Form\Update\ValidateUserPasswordUpdate;
use Illuminate\Http\JsonResponse;

interface IUserPasswordUpdateRepository
{
    public function update(ValidateUserPasswordUpdate $request): JsonResponse;
}
