<?php

/*
 * Home → Get started checklist: hide it, or say you have no debts. The checklist is part of the Home page (site.pages.home).
 * Posted by public/js/site/home/calls/settingSetupUpdate.js.
 */

use App\Http\Controllers\Site\Home\Setup\Form\Update\SettingSetupUpdateController;
use Illuminate\Support\Facades\Route;
//vpx_imports
Route::prefix('site')->group(function(){
    Route::post('home/setup/update',[SettingSetupUpdateController::class,'update'])->name('site.home.setup.update');
    //vpx_attach
});
