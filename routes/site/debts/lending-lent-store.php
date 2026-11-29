<?php

/*
 * Debts → Money you lent: what others owe you (site.sections.lent).
 * Posted by public/js/site/debts/calls/lendingLentStore.js.
 */

use App\Http\Controllers\Site\Debts\Lent\Form\Store\LendingLentStoreController;
use Illuminate\Support\Facades\Route;
//vpx_imports
Route::prefix('site')->group(function(){
    Route::post('debts/lent/store',[LendingLentStoreController::class,'store'])->name('site.debts.lent.store');
    Route::post('debts/lent/returned',[LendingLentStoreController::class,'returned'])->name('site.debts.lent.returned');
    Route::post('debts/lent/due',[LendingLentStoreController::class,'due'])->name('site.debts.lent.due');
    Route::post('debts/lent/delete',[LendingLentStoreController::class,'delete'])->name('site.debts.lent.delete');
    //vpx_attach
});
