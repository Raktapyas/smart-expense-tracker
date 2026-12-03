<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\BudgetController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\CategoryRuleController;
use App\Http\Controllers\CategorySuggestionController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ExportController;
use App\Http\Controllers\ImportController;
use App\Http\Controllers\InsightController;
use App\Http\Controllers\RecurringTransactionController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\TransactionController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/dashboard');

Route::middleware('guest')->group(function () {
    Route::get('/register', [RegisterController::class, 'create'])->name('register');
    Route::post('/register', [RegisterController::class, 'store']);
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store']);
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');
    Route::resource('accounts', AccountController::class)->except(['show', 'destroy']);
    Route::patch('/accounts/{account}/archive', [AccountController::class, 'archive'])->name('accounts.archive');
    Route::resource('transactions', TransactionController::class)->except(['show']);
    Route::resource('budgets', BudgetController::class)->except(['show']);
    Route::resource('categories', CategoryController::class)->except(['show']);
    Route::get('/categorise', CategorySuggestionController::class)
        ->middleware('throttle:60,1')->name('categorise');
    Route::resource('rules', CategoryRuleController::class)->only(['index', 'store', 'destroy']);
    Route::get('/insights', InsightController::class)->name('insights.index');
    Route::get('/export/transactions', ExportController::class)->name('export.transactions');
    Route::get('/import', [ImportController::class, 'create'])->name('import.create');
    Route::get('/import/template', [ImportController::class, 'template'])->name('import.template');
    Route::post('/import', [ImportController::class, 'upload'])->middleware('throttle:20,1')->name('import.upload');
    Route::get('/import/{token}', [ImportController::class, 'show'])->whereUuid('token')->name('import.show');
    Route::post('/import/{token}', [ImportController::class, 'store'])->whereUuid('token')->name('import.store');
    Route::delete('/import/{token}', [ImportController::class, 'destroy'])->whereUuid('token')->name('import.destroy');
    Route::patch('/recurring/{recurring}/toggle', [RecurringTransactionController::class, 'toggle'])->name('recurring.toggle');
    Route::resource('recurring', RecurringTransactionController::class)->except(['show']);
    Route::get('/settings', [SettingsController::class, 'edit'])->name('settings.edit');
    Route::patch('/settings/profile', [SettingsController::class, 'updateProfile'])->name('settings.profile.update');
    Route::put('/settings/password', [SettingsController::class, 'updatePassword'])
        ->middleware('throttle:6,1')->name('settings.password.update');
    Route::delete('/settings/account', [SettingsController::class, 'destroy'])
        ->middleware('throttle:6,1')->name('settings.account.destroy');
    Route::get('/dashboard', DashboardController::class)->name('dashboard');
});
