<?php

use Illuminate\Support\Facades\Route;
use Modules\Dashboard\Http\Controllers\ActivityController;
use Modules\Dashboard\Http\Controllers\DashboardController;
use Modules\Dashboard\Http\Controllers\SearchController;

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/activity', ActivityController::class)->name('activity');
    Route::get('/search', SearchController::class)->middleware('throttle:90,1')->name('search');
});
