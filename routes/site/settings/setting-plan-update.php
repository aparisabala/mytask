<?php

/*
 * Settings → Plan: plan start month and the money rules (buffer, peace allowance, exchange rate).
 * Posted by public/js/site/settings/calls/settingPlanUpdate.js from the Settings page.
 */

use App\Http\Controllers\Site\Settings\Plan\Form\Update\SettingPlanUpdateController;
use Illuminate\Support\Facades\Route;
//vpx_imports
Route::prefix('site')->group(function(){
    Route::post('settings/plan/update',[SettingPlanUpdateController::class,'update'])->name('site.settings.plan.update');
    //vpx_attach
});
