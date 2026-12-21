<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\AccountPageController;
use App\Http\Controllers\AnalyticsController;
use App\Http\Controllers\BudgetController;
use App\Http\Controllers\ExchangeRateController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\TransactionController;
use App\Http\Controllers\TransactionPageController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/exchange-rates', [ExchangeRateController::class, 'index'])->name('exchange-rates.index');
Route::post('/exchange-rates/fetch', [ExchangeRateController::class, 'fetch'])->name('exchange-rates.fetch');

Route::middleware('auth')->group(function () {
    Route::get('/dashboard', [AnalyticsController::class, 'index'])->name('dashboard');
    Route::get('/analytics', [AnalyticsController::class, 'index'])->name('analytics.index');
    Route::get('/transactions', [TransactionPageController::class, 'index'])->name('transactions.page.index');
    Route::post('/transactions', [TransactionPageController::class, 'store'])->name('transactions.page.store');
    Route::post('/accounts', [AccountPageController::class, 'store'])->name('accounts.page.store');
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    Route::prefix('api')->group(function () {
        Route::apiResource('accounts', AccountController::class);
        Route::apiResource('transactions', TransactionController::class);
        Route::apiResource('budgets', BudgetController::class);
    });
});

require __DIR__.'/auth.php';
