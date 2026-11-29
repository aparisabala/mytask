<?php

declare(strict_types=1);

namespace App\Http\Controllers\Site\Settings\Category\Form\Store;

use App\Http\Controllers\Controller;
use App\Http\Requests\Site\Settings\Category\Form\Store\ValidateSettingCategoryStore;
use App\Repositories\Site\Settings\Category\Form\Store\ISettingCategoryStoreRepository;
use App\Traits\BaseTrait;
use Illuminate\Http\JsonResponse;

/**
 * Settings → Income & cost types: the user's own types, next to the built-in ones. The lists are part of
 * the Settings page (site.pages.settings).
 */
class SettingCategoryStoreController extends Controller
{
    use BaseTrait;

    public function __construct(private ISettingCategoryStoreRepository $iSettingCategoryStoreRepo)
    {
        $this->middleware(['auth:web']);
        $this->lang = 'site.settings.category.form.store';
        $this->middleware(function ($request, $next) {
            $request->merge(['lang' => $this->lang]);
            return $next($request);
        });
    }

    /**
     * Add one of your own types.
     *
     * @param ValidateSettingCategoryStore $request
     * @return JsonResponse
     */
    public function store(ValidateSettingCategoryStore $request): JsonResponse
    {
        return $this->iSettingCategoryStoreRepo->store($request);
    }

    /**
     * Remove one of your own types (entries that use it keep it).
     *
     * @param ValidateSettingCategoryStore $request
     * @return JsonResponse
     */
    public function delete(ValidateSettingCategoryStore $request): JsonResponse
    {
        return $this->iSettingCategoryStoreRepo->delete($request);
    }
}
