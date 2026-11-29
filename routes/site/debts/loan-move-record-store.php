<?php

/*
 * Debts → records on a debt: payments and additions, one at a time or for all debts at once (site.sections.sheet).
 * Posted by public/js/site/debts/calls/loanMoveRecordStore.js.
 */

use App\Http\Controllers\Site\Debts\Record\Form\Store\LoanMoveRecordStoreController;
use Illuminate\Support\Facades\Route;
//vpx_imports
Route::prefix('site')->group(function(){
    Route::post('debts/record/store',[LoanMoveRecordStoreController::class,'store'])->name('site.debts.record.store');
    Route::post('debts/record/sheet',[LoanMoveRecordStoreController::class,'sheet'])->name('site.debts.record.sheet');
    Route::post('debts/record/delete',[LoanMoveRecordStoreController::class,'delete'])->name('site.debts.record.delete');
    //vpx_attach
});
