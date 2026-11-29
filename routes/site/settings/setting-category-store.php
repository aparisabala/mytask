<?php

/*
 * Settings → Income & cost types: add one of your own types, or remove one you added.
 * Posted by public/js/site/settings/calls/settingCategoryStore.js from the Settings page.
 */

use App\Http\Controllers\Site\Settings\Category\Form\Store\SettingCategoryStoreController;
use Illuminate\Support\Facades\Route;
//vpx_imports
Route::prefix('site')->group(function(){
    Route::post('settings/category/store',[SettingCategoryStoreController::class,'store'])->name('site.settings.category.store');
    Route::post('settings/category/delete',[SettingCategoryStoreController::class,'delete'])->name('site.settings.category.delete');
    //vpx_attach
});
