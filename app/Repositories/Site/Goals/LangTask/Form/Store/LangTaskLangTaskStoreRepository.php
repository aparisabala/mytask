<?php

declare(strict_types=1);

namespace App\Repositories\Site\Goals\LangTask\Form\Store;

use App\Http\Requests\Site\Goals\LangTask\Form\Store\ValidateLangTaskLangTaskStore;
use App\Models\LangTask;
use App\Models\Language;
use App\Repositories\Site\SiteRepository;
use App\Services\Site\Languages;
use Illuminate\Http\JsonResponse;

/**
 * Goals → Learn → tasks: what to do in each month of a learning item's timeline.
 */
class LangTaskLangTaskStoreRepository extends SiteRepository implements ILangTaskLangTaskStoreRepository
{
    /**
     * Add a task at the end of one month, or (scope = stage) of every month of the stage that month is in.
     *
     * @param ValidateLangTaskLangTaskStore $request
     * @return JsonResponse
     */
    public function store(ValidateLangTaskLangTaskStore $request): JsonResponse
    {
        $in = $request->validated();
        $langId = (int) $in['lang_id'];
        $months = (int) Language::owned()->whereKey($langId)->value('months');
        $m = (int) $in['m'];
        if ($m > $months) {
            return $this->refused($this->text($request, 'errors.past_end', ['months' => $months]));
        }
        $range = [$m];
        if ($this->str($in, 'scope') === 'stage') {
            $stage = Languages::stageOf(Languages::stages($langId), $m);
            if ($stage !== null) {
                $range = range(max(1, (int) $stage['from_m']), min($months, (int) $stage['to_m']));
            }
        }
        $text = $this->str($in, 'text');

        return $this->transaction('Lang_task_store_error', function () use ($langId, $range, $text, $request): JsonResponse {
            foreach ($range as $month) {
                $sort = (int) (LangTask::owned()->where('lang_id', $langId)->where('m', $month)->max('sort') ?? -1) + 1;
                LangTask::create(['lang_id' => $langId, 'm' => $month, 'sort' => $sort, 'text' => $text]);
            }
            $count = count($range);

            return $this->saved($this->text($request, 'added', ['count' => $count], $count));
        });
    }

    /**
     * Change the text of a task.
     *
     * @param ValidateLangTaskLangTaskStore $request
     * @return JsonResponse
     */
    public function update(ValidateLangTaskLangTaskStore $request): JsonResponse
    {
        $in = $request->validated();

        return $this->transaction('Lang_task_update_error', function () use ($in, $request): JsonResponse {
            LangTask::owned()->whereKey((int) $in['id'])->update(['text' => $this->str($in, 'text')]);

            return $this->saved($this->text($request, 'updated'));
        });
    }

    /**
     * Tick or untick a task; a ticked task remembers when it was done. No message: the tick shows it.
     *
     * @param ValidateLangTaskLangTaskStore $request
     * @return JsonResponse
     */
    public function toggle(ValidateLangTaskLangTaskStore $request): JsonResponse
    {
        $in = $request->validated();
        $done = $this->str($in, 'done') === '1';

        return $this->transaction('Lang_task_toggle_error', function () use ($in, $done): JsonResponse {
            LangTask::owned()->whereKey((int) $in['id'])->update(['done' => $done, 'done_at' => $done ? date('c') : null]);

            return $this->saved('');
        });
    }

    /**
     * Delete a task.
     *
     * @param ValidateLangTaskLangTaskStore $request
     * @return JsonResponse
     */
    public function delete(ValidateLangTaskLangTaskStore $request): JsonResponse
    {
        $id = (int) $request->validated()['id'];

        return $this->transaction('Lang_task_delete_error', function () use ($id, $request): JsonResponse {
            LangTask::owned()->whereKey($id)->delete();

            return $this->saved($this->text($request, 'deleted'));
        });
    }
}
