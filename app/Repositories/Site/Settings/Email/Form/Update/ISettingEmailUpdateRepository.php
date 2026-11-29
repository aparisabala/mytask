<?php

declare(strict_types=1);

namespace App\Repositories\Site\Settings\Email\Form\Update;

use App\Http\Requests\Site\Settings\Email\Form\Update\ValidateSettingEmailUpdate;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

interface ISettingEmailUpdateRepository
{
    public function update(ValidateSettingEmailUpdate $request): JsonResponse;

    public function test(Request $request): JsonResponse;

    public function sendReminders(Request $request): JsonResponse;
}
