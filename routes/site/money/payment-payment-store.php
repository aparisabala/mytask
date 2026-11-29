<?php

/*
 * Money → Payments due: dates to pay something by, with an email reminder (site.sections.payments).
 * Posted by public/js/site/money/calls/paymentPaymentStore.js.
 */

use App\Http\Controllers\Site\Money\Payment\Form\Store\PaymentPaymentStoreController;
use Illuminate\Support\Facades\Route;
//vpx_imports
Route::prefix('site')->group(function(){
    Route::post('money/payment/store',[PaymentPaymentStoreController::class,'store'])->name('site.money.payment.store');
    Route::post('money/payment/paid',[PaymentPaymentStoreController::class,'paid'])->name('site.money.payment.paid');
    Route::post('money/payment/delete',[PaymentPaymentStoreController::class,'delete'])->name('site.money.payment.delete');
    //vpx_attach
});
