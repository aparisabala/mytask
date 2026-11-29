<?php

declare(strict_types=1);

namespace App\Repositories\Site\Settings\Data\Form\Update;

use App\Models\Task;
use App\Repositories\Site\SiteRepository;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Settings → Your data → Reset: removes every month's tasks and their ticks. Money, debts, jobs, learning
 * and reviews are kept.
 */
class TaskDataUpdateRepository extends SiteRepository implements ITaskDataUpdateRepository
{
    /**
     * Clear all of the signed-in user's plan tasks.
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function update(Request $request): JsonResponse
    {
        return $this->transaction('Task_data_clear_error', function () use ($request): JsonResponse {
            Task::owned()->delete();

            return $this->saved($this->text($request, 'cleared'));
        });
    }
}
