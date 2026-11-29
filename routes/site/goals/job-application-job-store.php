<?php

/*
 * Goals → Applications: job and client applications (site.sections.jobs).
 * Posted by public/js/site/goals/calls/jobApplicationJobStore.js.
 */

use App\Http\Controllers\Site\Goals\Job\Form\Store\JobApplicationJobStoreController;
use Illuminate\Support\Facades\Route;
//vpx_imports
Route::prefix('site')->group(function(){
    Route::post('goals/job/store',[JobApplicationJobStoreController::class,'store'])->name('site.goals.job.store');
    Route::post('goals/job/status',[JobApplicationJobStoreController::class,'status'])->name('site.goals.job.status');
    Route::post('goals/job/delete',[JobApplicationJobStoreController::class,'delete'])->name('site.goals.job.delete');
    //vpx_attach
});
