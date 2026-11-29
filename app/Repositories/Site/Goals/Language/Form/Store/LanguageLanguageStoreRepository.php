<?php

declare(strict_types=1);

namespace App\Repositories\Site\Goals\Language\Form\Store;

use App\Http\Requests\Site\Goals\Language\Form\Store\ValidateLanguageLanguageStore;
use App\Models\Language;
use App\Repositories\Site\SiteRepository;
use App\Services\Site\Languages;
use Illuminate\Http\JsonResponse;

/**
 * Goals → Learn: things to learn. Each starts from a template (its stages and monthly tasks, see
 * App\Services\Site\Languages) or from a blank curve of the user's own length.
 */
class LanguageLanguageStoreRepository extends SiteRepository implements ILanguageLanguageStoreRepository
{
    /**
     * Add something to learn, and open it. Only the Chinese template has a name of its own; your own plan
     * chooses its length, the templates are 36 months.
     *
     * @param ValidateLanguageLanguageStore $request
     * @return JsonResponse
     */
    public function store(ValidateLanguageLanguageStore $request): JsonResponse
    {
        $in = $request->validated();
        $template = $this->str($in, 'template');
        $template = isset(Languages::STARTS[$template]) ? $template : 'own';
        $name = $this->str($in, 'name');
        if ($template !== 'chinese' && $name === '') {
            return $this->fieldError('name', $this->text($request, 'errors.name'));
        }
        $months = Languages::MONTHS;
        if ($template === 'own') {
            if ($this->num($in, 'months') === null) {
                return $this->fieldError('months', $this->text($request, 'errors.months'));
            }
            $months = (int) $in['months'];
        }

        return $this->transaction('Language_store_error', function () use ($in, $template, $name, $months, $request): JsonResponse {
            $id = Languages::create($template, $name, (string) $in['start'], (int) $in['daily_min'], $months, $this->str($in, 'unit'));

            return $this->saved($this->text($request, 'added', ['months' => $months]), 'goals?l='.$id);
        });
    }

    /**
     * Change a learning item. A shorter timeline drops the tasks and stages past its new end.
     *
     * @param ValidateLanguageLanguageStore $request
     * @return JsonResponse
     */
    public function update(ValidateLanguageLanguageStore $request): JsonResponse
    {
        $in = $request->validated();
        $id = (int) $in['id'];
        $months = (int) $in['months'];

        return $this->transaction('Language_update_error', function () use ($in, $id, $months, $request): JsonResponse {
            Language::owned()->whereKey($id)->update(['name' => $this->str($in, 'name'), 'start' => (string) $in['start'], 'months' => $months,
                'unit' => $this->str($in, 'unit') ?: 'lessons', 'daily_min' => (int) $in['daily_min']]);
            Languages::fitToMonths($id, $months);

            return $this->saved($this->text($request, 'updated'));
        });
    }

    /**
     * Delete a learning item with its stages, tasks and study log, and go back to the first item.
     *
     * @param ValidateLanguageLanguageStore $request
     * @return JsonResponse
     */
    public function delete(ValidateLanguageLanguageStore $request): JsonResponse
    {
        $id = (int) $request->validated()['id'];

        return $this->transaction('Language_delete_error', function () use ($id, $request): JsonResponse {
            Language::owned()->whereKey($id)->delete();

            return $this->saved($this->text($request, 'deleted'), 'goals');
        });
    }
}
