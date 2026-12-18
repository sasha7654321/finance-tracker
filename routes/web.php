<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\ExchangeRateController;
use App\Http\Controllers\AccountController;
use App\Http\Controllers\TransactionController;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/exchange-rates', [ExchangeRateController::class, 'index'])->name('exchange-rates.index');
Route::post('/exchange-rates/fetch', [ExchangeRateController::class, 'fetch'])->name('exchange-rates.fetch');
Route::middleware('auth')->prefix('api')->group(function () {
    Route::apiResource('accounts', AccountController::class);
    Route::apiResource('transactions', TransactionController::class);
});
