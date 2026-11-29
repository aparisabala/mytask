<?php

declare(strict_types=1);

namespace App\Repositories\Site\Settings\Data\Form\Update;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

interface ITaskDataUpdateRepository
{
    public function update(Request $request): JsonResponse;
}
