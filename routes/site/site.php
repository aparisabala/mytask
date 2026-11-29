<?php

use App\Http\Controllers\Site\Auth\AuthController;
use App\Http\Controllers\Site\DebtsController;
use App\Http\Controllers\Site\ExportController;
use App\Http\Controllers\Site\GoalsController;
use App\Http\Controllers\Site\HomeController;
use App\Http\Controllers\Site\LandingController;
use App\Http\Controllers\Site\MoneyController;
use App\Http\Controllers\Site\SettingsController;
use App\Http\Middleware\Site\DailyHousekeeping;
use App\Http\Middleware\Site\SecurityHeaders;
use Illuminate\Support\Facades\Route;

/*
 * The site app: the public landing page, sign up / log in (the "web" guard), and each user's own plan.
 * Loaded by RouteServiceProvider with the "web" middleware group. Route names start with "site.".
 * Saving is done by the generated PX endpoints in routes/site/<group>/*.php (for example site.money.entry.store),
 * posted by public/js/site/<group>/calls/*.js from <x-site::form call="money.entry.store">.
 */

Route::name('site.')->middleware(SecurityHeaders::class)->group(function () {
    Route::get('/', [LandingController::class, 'index'])->name('landing');

    Route::middleware('guest:web')->group(function () {
        Route::get('login', [AuthController::class, 'showLogin'])->name('login');
        Route::post('login', [AuthController::class, 'login'])->name('login.store');
        Route::get('register', [AuthController::class, 'showRegister'])->name('register');
        Route::post('register', [AuthController::class, 'register'])->name('register.store');
    });

    Route::post('logout', [AuthController::class, 'logout'])->middleware('auth:web')->name('logout');

    Route::middleware(['auth:web', DailyHousekeeping::class])->group(function () {
        // Pages
        Route::get('home', [HomeController::class, 'show'])->name('home');
        Route::get('money', [MoneyController::class, 'show'])->name('money');
        Route::get('debts', [DebtsController::class, 'show'])->name('debts');
        Route::get('goals', [GoalsController::class, 'show'])->name('goals');
        Route::get('settings', [SettingsController::class, 'show'])->name('settings');

        // Downloads
        Route::get('export/{what}', [ExportController::class, 'csv'])->name('export');
        Route::get('backup', [ExportController::class, 'backup'])->name('backup');
    });
});
