<?php

use App\Http\Controllers\Api\V1\Admin\Site\User\RegisteredUserController;
use Illuminate\Support\Facades\Route;
//vpx_imports
Route::prefix('admin')->group(function(){
    Route::get('site/users', [RegisteredUserController::class, 'index'])->name('admin.site.users.index');
    //vpx_attach
});
