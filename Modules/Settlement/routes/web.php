<?php

use Illuminate\Support\Facades\Route;
use Modules\Settlement\Http\Controllers\SettlementController;

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/settlements', [SettlementController::class, 'overview'])->name('settlements.index');
    Route::patch('/settlements/{settlement}/mark-paid', [SettlementController::class, 'markPaid'])->name('settlements.mark-paid');
    Route::patch('/settlements/{settlement}/reopen', [SettlementController::class, 'reopen'])->name('settlements.reopen');
    Route::post('/settlements/{settlement}/remind', [SettlementController::class, 'remind'])->middleware('throttle:10,1')->name('settlements.remind');

    Route::get('/trips/{trip}/settlements', [SettlementController::class, 'index'])->name('trips.settlements');
    Route::post('/trips/{trip}/settlements/calculate', [SettlementController::class, 'calculate'])->name('trips.settlements.calculate');
});
