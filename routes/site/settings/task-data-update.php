<?php

/*
 * Settings → Your data → Reset: clear every plan task. Posted by public/js/site/settings/calls/taskDataUpdate.js.
 */

use App\Http\Controllers\Site\Settings\Data\Form\Update\TaskDataUpdateController;
use Illuminate\Support\Facades\Route;
//vpx_imports
Route::prefix('site')->group(function(){
    Route::post('settings/data/update',[TaskDataUpdateController::class,'update'])->name('site.settings.data.update');
    //vpx_attach
});
