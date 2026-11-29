<?php

/*
 * Money → Income plan: what you expect to earn (site.sections.income).
 * Posted by public/js/site/money/calls/incomePlanIncomeStore.js.
 */

use App\Http\Controllers\Site\Money\Income\Form\Store\IncomePlanIncomeStoreController;
use Illuminate\Support\Facades\Route;
//vpx_imports
Route::prefix('site')->group(function(){
    Route::post('money/income/store',[IncomePlanIncomeStoreController::class,'store'])->name('site.money.income.store');
    Route::post('money/income/delete',[IncomePlanIncomeStoreController::class,'delete'])->name('site.money.income.delete');
    //vpx_attach
});
