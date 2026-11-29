<?php

declare(strict_types=1);

namespace App\Repositories\Site\Settings\Category\Form\Store;

use App\Http\Requests\Site\Settings\Category\Form\Store\ValidateSettingCategoryStore;
use App\Repositories\Site\SiteRepository;
use App\Services\Site\Categories;
use Illuminate\Http\JsonResponse;

/**
 * Settings → Income & cost types. The user's own types are kept in their settings; the rules for them
 * (no duplicates, names are tidied) live in App\Services\Site\Categories, which the money forms share.
 */
class SettingCategoryStoreRepository extends SiteRepository implements ISettingCategoryStoreRepository
{
    /**
     * Add one of your own types. A name that is already there (in any letter case) is kept as it is.
     *
     * @param ValidateSettingCategoryStore $request
     * @return JsonResponse
     */
    public function store(ValidateSettingCategoryStore $request): JsonResponse
    {
        $in = $request->validated();
        $kind = (string) $in['kind'];

        return $this->transaction('Setting_category_store_error', function () use ($in, $kind, $request): JsonResponse {
            $name = Categories::add($kind, (string) $in['name']);

            return $this->saved($this->text($request, 'added', ['name' => $name, 'kind' => mb_strtolower(Categories::KINDS[$kind] ?? '')]));
        });
    }

    /**
     * Remove one of your own types. Built-in types can't be removed.
     *
     * @param ValidateSettingCategoryStore $request
     * @return JsonResponse
     */
    public function delete(ValidateSettingCategoryStore $request): JsonResponse
    {
        $in = $request->validated();
        $kind = (string) $in['kind'];
        $name = (string) $in['name'];
        if (! in_array($name, Categories::custom($kind), true)) {
            return $this->refused($this->text($request, 'errors.not_own'));
        }

        return $this->transaction('Setting_category_delete_error', function () use ($kind, $name, $request): JsonResponse {
            Categories::remove($kind, $name);

            return $this->saved($this->text($request, 'removed', ['name' => $name]));
        });
    }
}
