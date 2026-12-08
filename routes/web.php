<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\ExchangeRateController;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/exchange-rates', [ExchangeRateController::class, 'index'])->name('exchange-rates.index');
Route::post('/exchange-rates/fetch', [ExchangeRateController::class, 'fetch'])->name('exchange-rates.fetch');
