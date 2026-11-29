<?php

declare(strict_types=1);

namespace App\Repositories\Site\Goals\Study\Form\Store;

use App\Http\Requests\Site\Goals\Study\Form\Store\ValidateStudyLogStudyStore;
use App\Models\StudyLog;
use App\Repositories\Site\SiteRepository;
use Illuminate\Http\JsonResponse;

/**
 * Goals → Learn → study log: the time spent, which the learning item's progress is measured against.
 */
class StudyLogStudyStoreRepository extends SiteRepository implements IStudyLogStudyStoreRepository
{
    /**
     * Log study time on one of the user's learning items (checked by the form request).
     *
     * @param ValidateStudyLogStudyStore $request
     * @return JsonResponse
     */
    public function store(ValidateStudyLogStudyStore $request): JsonResponse
    {
        $in = $request->validated();

        return $this->transaction('Study_log_store_error', function () use ($in, $request): JsonResponse {
            StudyLog::create(['lang_id' => (int) $in['lang_id'], 'd' => (string) $in['d'], 'minutes' => (int) $in['minutes'],
                'words' => (int) ($this->num($in, 'words') ?? 0), 'skill' => $this->str($in, 'skill'), 'note' => $this->str($in, 'note')]);

            return $this->saved($this->text($request, 'added'));
        });
    }

    /**
     * Delete a study log entry.
     *
     * @param ValidateStudyLogStudyStore $request
     * @return JsonResponse
     */
    public function delete(ValidateStudyLogStudyStore $request): JsonResponse
    {
        $id = (int) $request->validated()['id'];

        return $this->transaction('Study_log_delete_error', function () use ($id, $request): JsonResponse {
            StudyLog::owned()->whereKey($id)->delete();

            return $this->saved($this->text($request, 'deleted'));
        });
    }
}
