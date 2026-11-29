<?php

/*
 * Money → Balances → Move money between your accounts (site.sections.balances).
 * Posted by public/js/site/money/calls/transferTransferStore.js.
 */

use App\Http\Controllers\Site\Money\Transfer\Form\Store\TransferTransferStoreController;
use Illuminate\Support\Facades\Route;
//vpx_imports
Route::prefix('site')->group(function(){
    Route::post('money/transfer/store',[TransferTransferStoreController::class,'store'])->name('site.money.transfer.store');
    Route::post('money/transfer/delete',[TransferTransferStoreController::class,'delete'])->name('site.money.transfer.delete');
    //vpx_attach
});
