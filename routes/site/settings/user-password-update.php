<?php

/*
 * Settings → Account: change your password. Posted by public/js/site/settings/calls/userPasswordUpdate.js.
 */

use App\Http\Controllers\Site\Settings\Password\Form\Update\UserPasswordUpdateController;
use Illuminate\Support\Facades\Route;
//vpx_imports
Route::prefix('site')->group(function(){
    Route::post('settings/password/update',[UserPasswordUpdateController::class,'update'])->name('site.settings.password.update');
    //vpx_attach
});
