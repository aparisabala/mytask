<?php

/*
 * Goals → Plan and Home → This month: the tasks of the 36-month plan. Shown on the Goals page (site.sections.plan) and Home.
 * Posted by public/js/site/plan/calls/taskTaskStore.js.
 */

use App\Http\Controllers\Site\Plan\Task\Form\Store\TaskTaskStoreController;
use Illuminate\Support\Facades\Route;
//vpx_imports
Route::prefix('site')->group(function(){
    Route::post('plan/task/store',[TaskTaskStoreController::class,'store'])->name('site.plan.task.store');
    Route::post('plan/task/update',[TaskTaskStoreController::class,'update'])->name('site.plan.task.update');
    Route::post('plan/task/toggle',[TaskTaskStoreController::class,'toggle'])->name('site.plan.task.toggle');
    Route::post('plan/task/delete',[TaskTaskStoreController::class,'delete'])->name('site.plan.task.delete');
    //vpx_attach
});
