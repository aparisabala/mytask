<?php

declare(strict_types=1);

namespace App\Http\Controllers\Site\Goals\Language\Form\Store;

use App\Http\Controllers\Controller;
use App\Http\Requests\Site\Goals\Language\Form\Store\ValidateLanguageLanguageStore;
use App\Repositories\Site\Goals\Language\Form\Store\ILanguageLanguageStoreRepository;
use App\Traits\BaseTrait;
use Illuminate\Http\JsonResponse;

/**
 * Goals → Learn: the things you learn, each on its own learning curve (site.sections.learn).
 * Called by PX from public/js/site/goals/calls/languageLanguageStore.js.
 */
class LanguageLanguageStoreController extends Controller
{
    use BaseTrait;

    public function __construct(private ILanguageLanguageStoreRepository $iLanguageLanguageStoreRepo)
    {
        $this->middleware(['auth:web']);
        $this->lang = 'site.goals.language.form.store';
        $this->middleware(function ($request, $next) {
            $request->merge(['lang' => $this->lang]);
            return $next($request);
        });
    }

    /**
     * Add something to learn, from a starting template or your own.
     *
     * @param ValidateLanguageLanguageStore $request
     * @return JsonResponse
     */
    public function store(ValidateLanguageLanguageStore $request): JsonResponse
    {
        return $this->iLanguageLanguageStoreRepo->store($request);
    }

    /**
     * Change a learning item's name, start, length, unit and daily time.
     *
     * @param ValidateLanguageLanguageStore $request
     * @return JsonResponse
     */
    public function update(ValidateLanguageLanguageStore $request): JsonResponse
    {
        return $this->iLanguageLanguageStoreRepo->update($request);
    }

    /**
     * Delete a learning item and its log.
     *
     * @param ValidateLanguageLanguageStore $request
     * @return JsonResponse
     */
    public function delete(ValidateLanguageLanguageStore $request): JsonResponse
    {
        return $this->iLanguageLanguageStoreRepo->delete($request);
    }
}
