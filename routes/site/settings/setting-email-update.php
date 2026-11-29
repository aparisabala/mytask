<?php

/*
 * Settings → Email reminders: turn them on or off and choose the address; send a test email; send the reminders
 * that are due now. Posted by public/js/site/settings/calls/settingEmailUpdate.js from the Settings page.
 */

use App\Http\Controllers\Site\Settings\Email\Form\Update\SettingEmailUpdateController;
use Illuminate\Support\Facades\Route;
//vpx_imports
Route::prefix('site')->group(function(){
    Route::post('settings/email/update',[SettingEmailUpdateController::class,'update'])->name('site.settings.email.update');
    Route::post('settings/email/test',[SettingEmailUpdateController::class,'test'])->name('site.settings.email.test');
    Route::post('settings/email/send-reminders',[SettingEmailUpdateController::class,'sendReminders'])->name('site.settings.email.send');
    //vpx_attach
});
