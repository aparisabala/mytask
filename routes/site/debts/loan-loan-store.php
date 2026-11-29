<?php

/*
 * Debts: the money you owe (site.sections.sheet).
 * Posted by public/js/site/debts/calls/loanLoanStore.js.
 */

use App\Http\Controllers\Site\Debts\Loan\Form\Store\LoanLoanStoreController;
use Illuminate\Support\Facades\Route;
//vpx_imports
Route::prefix('site')->group(function(){
    Route::post('debts/loan/store',[LoanLoanStoreController::class,'store'])->name('site.debts.loan.store');
    Route::post('debts/loan/update',[LoanLoanStoreController::class,'update'])->name('site.debts.loan.update');
    Route::post('debts/loan/delete',[LoanLoanStoreController::class,'delete'])->name('site.debts.loan.delete');
    //vpx_attach
});
