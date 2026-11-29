<?php

/*
 * Goals → Learn → study log: time spent on a learning item (site.sections.learn).
 * Posted by public/js/site/goals/calls/studyLogStudyStore.js.
 */

use App\Http\Controllers\Site\Goals\Study\Form\Store\StudyLogStudyStoreController;
use Illuminate\Support\Facades\Route;
//vpx_imports
Route::prefix('site')->group(function(){
    Route::post('goals/study/store',[StudyLogStudyStoreController::class,'store'])->name('site.goals.study.store');
    Route::post('goals/study/delete',[StudyLogStudyStoreController::class,'delete'])->name('site.goals.study.delete');
    //vpx_attach
});
