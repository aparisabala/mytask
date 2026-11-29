<?php

/*
 * Goals → Learn → monthly tasks of a learning item (site.sections.learn).
 * Posted by public/js/site/goals/calls/langTaskLangTaskStore.js.
 */

use App\Http\Controllers\Site\Goals\LangTask\Form\Store\LangTaskLangTaskStoreController;
use Illuminate\Support\Facades\Route;
//vpx_imports
Route::prefix('site')->group(function(){
    Route::post('goals/lang-task/store',[LangTaskLangTaskStoreController::class,'store'])->name('site.goals.lang-task.store');
    Route::post('goals/lang-task/update',[LangTaskLangTaskStoreController::class,'update'])->name('site.goals.lang-task.update');
    Route::post('goals/lang-task/toggle',[LangTaskLangTaskStoreController::class,'toggle'])->name('site.goals.lang-task.toggle');
    Route::post('goals/lang-task/delete',[LangTaskLangTaskStoreController::class,'delete'])->name('site.goals.lang-task.delete');
    //vpx_attach
});
