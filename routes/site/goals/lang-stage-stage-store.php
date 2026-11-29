<?php

/*
 * Goals → Learn → Learning curve: the stages of a learning item (site.sections.learn).
 * Posted by public/js/site/goals/calls/langStageStageStore.js.
 */

use App\Http\Controllers\Site\Goals\Stage\Form\Store\LangStageStageStoreController;
use Illuminate\Support\Facades\Route;
//vpx_imports
Route::prefix('site')->group(function(){
    Route::post('goals/stage/store',[LangStageStageStoreController::class,'store'])->name('site.goals.stage.store');
    Route::post('goals/stage/update',[LangStageStageStoreController::class,'update'])->name('site.goals.stage.update');
    Route::post('goals/stage/delete',[LangStageStageStoreController::class,'delete'])->name('site.goals.stage.delete');
    //vpx_attach
});
