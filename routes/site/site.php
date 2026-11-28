<?php

use App\Http\Controllers\Site\Actions\DebtActions;
use App\Http\Controllers\Site\Actions\GoalActions;
use App\Http\Controllers\Site\Actions\MoneyActions;
use App\Http\Controllers\Site\Actions\PaymentActions;
use App\Http\Controllers\Site\Actions\PlanActions;
use App\Http\Controllers\Site\Actions\SettingsActions;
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
 * Loaded by RouteServiceProvider with the "web" middleware group. Route names start with "site.";
 * <x-site::form action="entry_add"> posts to route('site.entry_add').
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

        // Plan
        Route::post('plan/tasks/toggle', [PlanActions::class, 'toggleTask'])->name('task_toggle');
        Route::post('plan/tasks/add', [PlanActions::class, 'addTask'])->name('task_add');
        Route::post('plan/tasks/edit', [PlanActions::class, 'editTask'])->name('task_edit');
        Route::post('plan/tasks/delete', [PlanActions::class, 'deleteTask'])->name('task_delete');
        Route::post('plan/tasks/clear', [PlanActions::class, 'clearTasks'])->name('tasks_clear');
        Route::post('plan/review', [PlanActions::class, 'saveReview'])->name('review_save');

        // Money
        Route::post('money/entries/add', [MoneyActions::class, 'addEntry'])->name('entry_add');
        Route::post('money/entries/delete', [MoneyActions::class, 'deleteEntry'])->name('entry_delete');
        Route::post('money/types/add', [MoneyActions::class, 'addCategory'])->name('category_add');
        Route::post('money/types/delete', [MoneyActions::class, 'deleteCategory'])->name('category_delete');
        Route::post('money/income-plan/add', [MoneyActions::class, 'addPlannedIncome'])->name('income_plan_add');
        Route::post('money/income-plan/delete', [MoneyActions::class, 'deletePlannedIncome'])->name('income_plan_delete');
        Route::post('money/accounts/add', [MoneyActions::class, 'addAccount'])->name('account_add');
        Route::post('money/accounts/set-balance', [MoneyActions::class, 'setBalance'])->name('account_set');
        Route::post('money/accounts/update', [MoneyActions::class, 'updateAccount'])->name('account_update');
        Route::post('money/accounts/delete', [MoneyActions::class, 'deleteAccount'])->name('account_delete');
        Route::post('money/transfers/add', [MoneyActions::class, 'addTransfer'])->name('transfer_add');
        Route::post('money/transfers/delete', [MoneyActions::class, 'deleteTransfer'])->name('transfer_delete');

        // Payment dates and email reminders
        Route::post('money/payments/add', [PaymentActions::class, 'add'])->name('payment_add');
        Route::post('money/payments/delete', [PaymentActions::class, 'delete'])->name('payment_delete');
        Route::post('money/payments/paid', [PaymentActions::class, 'paid'])->name('payment_paid');
        Route::post('settings/email', [PaymentActions::class, 'saveEmail'])->name('email_save');
        Route::post('settings/email/test', [PaymentActions::class, 'testEmail'])->name('email_test');
        Route::post('settings/email/send-reminders', [PaymentActions::class, 'runReminders'])->name('reminders_run');

        // Debts
        Route::post('debts/add', [DebtActions::class, 'addLoan'])->name('loan_add');
        Route::post('debts/update', [DebtActions::class, 'updateLoan'])->name('loan_update');
        Route::post('debts/delete', [DebtActions::class, 'deleteLoan'])->name('loan_delete');
        Route::post('debts/records/add', [DebtActions::class, 'addMove'])->name('move_add');
        Route::post('debts/records/delete', [DebtActions::class, 'deleteMove'])->name('move_delete');
        Route::post('debts/payments', [DebtActions::class, 'saveSheet'])->name('sheet_save');
        Route::post('debts/lent/add', [DebtActions::class, 'addLending'])->name('lend_add');
        Route::post('debts/lent/returned', [DebtActions::class, 'lendingReturned'])->name('lend_returned');
        Route::post('debts/lent/due', [DebtActions::class, 'lendingDue'])->name('lend_due');
        Route::post('debts/lent/delete', [DebtActions::class, 'deleteLending'])->name('lend_delete');
        Route::post('debts/simulator', [DebtActions::class, 'saveSimulator'])->name('sim_save');

        // Goals: languages and applications
        Route::post('goals/study/add', [GoalActions::class, 'addStudy'])->name('study_add');
        Route::post('goals/study/delete', [GoalActions::class, 'deleteStudy'])->name('study_delete');
        Route::post('goals/languages/tasks/toggle', [GoalActions::class, 'toggleLangTask'])->name('ltask_toggle');
        Route::post('goals/languages/add', [GoalActions::class, 'addLanguage'])->name('lang_add');
        Route::post('goals/languages/update', [GoalActions::class, 'updateLanguage'])->name('lang_update');
        Route::post('goals/languages/delete', [GoalActions::class, 'deleteLanguage'])->name('lang_delete');
        Route::post('goals/languages/stages/add', [GoalActions::class, 'addStage'])->name('lstage_add');
        Route::post('goals/languages/stages/update', [GoalActions::class, 'updateStage'])->name('lstage_update');
        Route::post('goals/languages/stages/delete', [GoalActions::class, 'deleteStage'])->name('lstage_delete');
        Route::post('goals/languages/tasks/add', [GoalActions::class, 'addLangTask'])->name('ltask_add');
        Route::post('goals/languages/tasks/edit', [GoalActions::class, 'editLangTask'])->name('ltask_edit');
        Route::post('goals/languages/tasks/delete', [GoalActions::class, 'deleteLangTask'])->name('ltask_delete');
        Route::post('goals/jobs/add', [GoalActions::class, 'addJob'])->name('job_add');
        Route::post('goals/jobs/status', [GoalActions::class, 'setJobStatus'])->name('job_status');
        Route::post('goals/jobs/delete', [GoalActions::class, 'deleteJob'])->name('job_delete');

        // Settings
        Route::post('settings', [SettingsActions::class, 'save'])->name('settings_save');
        Route::post('settings/password', [SettingsActions::class, 'changePassword'])->name('password_change');
        Route::post('setup', [SettingsActions::class, 'setup'])->name('setup');
    });
});
