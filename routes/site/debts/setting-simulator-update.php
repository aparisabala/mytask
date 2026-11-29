<?php

/*
 * Debts → Simulator: the assumptions behind the plan's debt-free date (site.sections.simulator).
 * Posted by public/js/site/debts/calls/settingSimulatorUpdate.js.
 */

use App\Http\Controllers\Site\Debts\Simulator\Form\Update\SettingSimulatorUpdateController;
use Illuminate\Support\Facades\Route;
//vpx_imports
Route::prefix('site')->group(function(){
    Route::post('debts/simulator/update',[SettingSimulatorUpdateController::class,'update'])->name('site.debts.simulator.update');
    //vpx_attach
});
