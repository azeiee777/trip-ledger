<?php

use Illuminate\Support\Facades\Route;
use Modules\Member\Http\Controllers\InvitationController;
use Modules\Member\Http\Controllers\MemberController;

Route::middleware(['auth', 'verified'])->group(function () {
    Route::post('/trips/{trip}/members', [MemberController::class, 'store'])->middleware('throttle:30,1')->name('trips.members.store');
    Route::put('/trips/{trip}/members/{member}', [MemberController::class, 'update'])->name('trips.members.update');
    Route::patch('/trips/{trip}/members/{member}/toggle', [MemberController::class, 'toggle'])->name('trips.members.toggle');
    Route::delete('/trips/{trip}/members/{member}', [MemberController::class, 'destroy'])->name('trips.members.destroy');
    Route::post('/trips/{trip}/members/{member}/resend-invite', [MemberController::class, 'resendInvite'])->middleware('throttle:10,1')->name('trips.members.resend-invite');
    Route::patch('/trips/{trip}/members/{member}/email', [MemberController::class, 'updateEmail'])->middleware('throttle:10,1')->name('trips.members.update-email');
    Route::post('/trips/{trip}/invite-link/reset', [MemberController::class, 'resetInviteLink'])->name('trips.invite-link.reset');
    Route::post('/trips/{trip}/car-groups', [MemberController::class, 'storeCarGroup'])->name('trips.cargroups.store');
    Route::delete('/trips/{trip}/car-groups/{carGroup}', [MemberController::class, 'destroyCarGroup'])->name('trips.cargroups.destroy');

    Route::post('/invitations/{member}/accept', [InvitationController::class, 'accept'])->name('invitations.accept');
    Route::post('/invitations/{member}/decline', [InvitationController::class, 'decline'])->name('invitations.decline');
});
