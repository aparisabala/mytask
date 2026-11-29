<?php

/*
 * Money → income and costs: add one (from Home, Money or the + Add menu) or delete one from a list.
 * Posted by public/js/site/money/calls/entryEntryStore.js.
 */

use App\Http\Controllers\Site\Money\Entry\Form\Store\EntryEntryStoreController;
use Illuminate\Support\Facades\Route;
//vpx_imports
Route::prefix('site')->group(function(){
    Route::post('money/entry/store',[EntryEntryStoreController::class,'store'])->name('site.money.entry.store');
    Route::post('money/entry/delete',[EntryEntryStoreController::class,'delete'])->name('site.money.entry.delete');
    //vpx_attach
});
