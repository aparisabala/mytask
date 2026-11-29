<?php

/*
 * Goals → Plan → Month review: a note and a mood for each plan month (site.sections.plan).
 * Posted by public/js/site/plan/calls/reviewReviewUpdate.js.
 */

use App\Http\Controllers\Site\Plan\Review\Form\Update\ReviewReviewUpdateController;
use Illuminate\Support\Facades\Route;
//vpx_imports
Route::prefix('site')->group(function(){
    Route::post('plan/review/update',[ReviewReviewUpdateController::class,'update'])->name('site.plan.review.update');
    //vpx_attach
});
