<?php

use Illuminate\Support\Facades\Route;
use Modules\Expense\Http\Controllers\ExpenseApprovalController;
use Modules\Expense\Http\Controllers\ExpenseCommentController;
use Modules\Expense\Http\Controllers\ExpenseController;
use Modules\Expense\Http\Controllers\ReceiptController;

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/expenses', [ExpenseController::class, 'index'])->name('expenses.index');
    Route::get('/expenses/export', [ExpenseController::class, 'export'])->name('expenses.export');

    Route::post('/trips/{trip}/expenses', [ExpenseController::class, 'store'])->name('trips.expenses.store');
    Route::get('/expenses/{expense}/edit', [ExpenseController::class, 'edit'])->name('expenses.edit');
    Route::put('/expenses/{expense}', [ExpenseController::class, 'update'])->name('expenses.update');
    Route::delete('/expenses/{expense}', [ExpenseController::class, 'destroy'])->name('expenses.destroy');
    Route::post('/expenses/{expense}/comments', [ExpenseCommentController::class, 'store'])->middleware('throttle:30,1')->name('expenses.comments.store');
    Route::delete('/comments/{comment}', [ExpenseCommentController::class, 'destroy'])->name('expenses.comments.destroy');
    Route::get('/expenses/{expense}/receipt', [ReceiptController::class, 'show'])->middleware('throttle:120,1')->name('expenses.receipt');

    Route::post('/expenses/{expense}/approve', [ExpenseApprovalController::class, 'approve'])->name('expenses.approve');
    Route::post('/expenses/{expense}/reject', [ExpenseApprovalController::class, 'reject'])->name('expenses.reject');
});
