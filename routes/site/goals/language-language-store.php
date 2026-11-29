<?php

/*
 * Goals → Learn: the things you learn, each on its own learning curve (site.sections.learn).
 * Posted by public/js/site/goals/calls/languageLanguageStore.js.
 */

use App\Http\Controllers\Site\Goals\Language\Form\Store\LanguageLanguageStoreController;
use Illuminate\Support\Facades\Route;
//vpx_imports
Route::prefix('site')->group(function(){
    Route::post('goals/language/store',[LanguageLanguageStoreController::class,'store'])->name('site.goals.language.store');
    Route::post('goals/language/update',[LanguageLanguageStoreController::class,'update'])->name('site.goals.language.update');
    Route::post('goals/language/delete',[LanguageLanguageStoreController::class,'delete'])->name('site.goals.language.delete');
    //vpx_attach
});
