<?php

declare(strict_types=1);

namespace App\Repositories\Site\Goals\Stage\Form\Store;

use App\Http\Requests\Site\Goals\Stage\Form\Store\ValidateLangStageStageStore;
use App\Models\LangStage;
use App\Models\Language;
use App\Repositories\Site\SiteRepository;
use Illuminate\Http\JsonResponse;

/**
 * Goals → Learn → Learning curve: the stages of a learning item. A stage covers months from_m to to_m of the
 * item's own timeline (1 to its length).
 */
class LangStageStageStoreRepository extends SiteRepository implements ILangStageStageStoreRepository
{
    /**
     * Add a stage to one of the user's learning items.
     *
     * @param ValidateLangStageStageStore $request
     * @return JsonResponse
     */
    public function store(ValidateLangStageStageStore $request): JsonResponse
    {
        $in = $request->validated();
        $langId = (int) $in['lang_id'];
        $problem = $this->monthsProblem($request, $in, $langId);
        if ($problem !== null) {
            return $this->refused($problem);
        }

        return $this->transaction('Lang_stage_store_error', function () use ($in, $langId, $request): JsonResponse {
            LangStage::create(['lang_id' => $langId] + $this->fields($in));

            return $this->saved($this->text($request, 'added'));
        });
    }

    /**
     * Change a stage.
     *
     * @param ValidateLangStageStageStore $request
     * @return JsonResponse
     */
    public function update(ValidateLangStageStageStore $request): JsonResponse
    {
        $in = $request->validated();
        $stage = LangStage::owned()->findOrFail((int) $in['id']); // the form request checked it is the user's
        $problem = $this->monthsProblem($request, $in, (int) $stage->lang_id);
        if ($problem !== null) {
            return $this->refused($problem);
        }

        return $this->transaction('Lang_stage_update_error', function () use ($in, $stage, $request): JsonResponse {
            $stage->update($this->fields($in));

            return $this->saved($this->text($request, 'updated'));
        });
    }

    /**
     * Remove a stage. Its months and their tasks stay.
     *
     * @param ValidateLangStageStageStore $request
     * @return JsonResponse
     */
    public function delete(ValidateLangStageStageStore $request): JsonResponse
    {
        $id = (int) $request->validated()['id'];

        return $this->transaction('Lang_stage_delete_error', function () use ($id, $request): JsonResponse {
            LangStage::owned()->whereKey($id)->delete();

            return $this->saved($this->text($request, 'deleted'));
        });
    }

    /**
     * Why the stage's months don't fit the item's timeline, or null when they do.
     *
     * @param array<string, mixed> $in
     */
    private function monthsProblem(ValidateLangStageStageStore $request, array $in, int $langId): ?string
    {
        $months = (int) Language::owned()->whereKey($langId)->value('months');
        $from = (int) $in['from_m'];
        $to = (int) $in['to_m'];
        if ($from > $months || $to > $months) {
            return $this->text($request, 'errors.past_end', ['months' => $months]);
        }

        return $to < $from ? $this->text($request, 'errors.order') : null;
    }

    /**
     * The stage's columns from the validated input.
     *
     * @param array<string, mixed> $in
     * @return array<string, int|string>
     */
    private function fields(array $in): array
    {
        return ['name' => $this->str($in, 'name'), 'from_m' => (int) $in['from_m'], 'to_m' => (int) $in['to_m'], 'goal' => $this->str($in, 'goal'),
            'words' => (int) ($this->num($in, 'target') ?? 0), 'exam' => $this->str($in, 'exam')];
    }
}
