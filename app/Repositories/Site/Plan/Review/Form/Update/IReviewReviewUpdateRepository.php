<?php

declare(strict_types=1);

namespace App\Repositories\Site\Plan\Review\Form\Update;

use App\Http\Requests\Site\Plan\Review\Form\Update\ValidateReviewReviewUpdate;
use Illuminate\Http\JsonResponse;

interface IReviewReviewUpdateRepository
{
    public function update(ValidateReviewReviewUpdate $request): JsonResponse;
}
