<?php

/*
 * Money → Balances: your accounts and their balances (site.sections.balances).
 * Posted by public/js/site/money/calls/accountAccountStore.js.
 */

use App\Http\Controllers\Site\Money\Account\Form\Store\AccountAccountStoreController;
use Illuminate\Support\Facades\Route;
//vpx_imports
Route::prefix('site')->group(function(){
    Route::post('money/account/store',[AccountAccountStoreController::class,'store'])->name('site.money.account.store');
    Route::post('money/account/balance',[AccountAccountStoreController::class,'balance'])->name('site.money.account.balance');
    Route::post('money/account/update',[AccountAccountStoreController::class,'update'])->name('site.money.account.update');
    Route::post('money/account/delete',[AccountAccountStoreController::class,'delete'])->name('site.money.account.delete');
    //vpx_attach
});
