<?php

declare(strict_types=1);

namespace App\Repositories\Site\Plan\Task\Form\Store;

use App\Http\Requests\Site\Plan\Task\Form\Store\ValidateTaskTaskStore;
use App\Models\Task;
use App\Repositories\Site\SiteRepository;
use Illuminate\Http\JsonResponse;

/**
 * The tasks of the 36-month plan. Every query is limited to the signed-in user's tasks (Task::owned()).
 */
class TaskTaskStoreRepository extends SiteRepository implements ITaskTaskStoreRepository
{
    /**
     * Add a task at the end of its month.
     *
     * @param ValidateTaskTaskStore $request
     * @return JsonResponse
     */
    public function store(ValidateTaskTaskStore $request): JsonResponse
    {
        $in = $request->validated();
        $m = (int) $in['m'];

        return $this->transaction('Task_store_error', function () use ($in, $m, $request): JsonResponse {
            $sort = (int) (Task::owned()->where('m', $m)->max('sort') ?? -1) + 1;
            Task::create(['m' => $m, 'sort' => $sort, 'text' => $this->str($in, 'text')]);

            return $this->saved($this->text($request, 'added'));
        });
    }

    /**
     * Change the text of a task.
     *
     * @param ValidateTaskTaskStore $request
     * @return JsonResponse
     */
    public function update(ValidateTaskTaskStore $request): JsonResponse
    {
        $in = $request->validated();

        return $this->transaction('Task_update_error', function () use ($in, $request): JsonResponse {
            Task::owned()->whereKey((int) $in['id'])->update(['text' => $this->str($in, 'text')]);

            return $this->saved($this->text($request, 'updated'));
        });
    }

    /**
     * Tick or untick a task; a ticked task remembers when it was done. No message: the tick shows it.
     *
     * @param ValidateTaskTaskStore $request
     * @return JsonResponse
     */
    public function toggle(ValidateTaskTaskStore $request): JsonResponse
    {
        $in = $request->validated();
        $done = $this->str($in, 'done') === '1';

        return $this->transaction('Task_toggle_error', function () use ($in, $done): JsonResponse {
            Task::owned()->whereKey((int) $in['id'])->update(['done' => $done, 'done_at' => $done ? date('c') : null]);

            return $this->saved('');
        });
    }

    /**
     * Delete a task.
     *
     * @param ValidateTaskTaskStore $request
     * @return JsonResponse
     */
    public function delete(ValidateTaskTaskStore $request): JsonResponse
    {
        $id = (int) $request->validated()['id'];

        return $this->transaction('Task_delete_error', function () use ($id, $request): JsonResponse {
            Task::owned()->whereKey($id)->delete();

            return $this->saved($this->text($request, 'deleted'));
        });
    }
}
