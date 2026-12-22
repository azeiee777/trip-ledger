<?php

use Illuminate\Support\Facades\Route;
use Modules\Member\Http\Controllers\InvitationController;
use Modules\Member\Http\Controllers\MemberController;
use Modules\Member\Http\Controllers\PeopleController;

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/people', [PeopleController::class, 'index'])->name('people.index');
    Route::post('/people', [PeopleController::class, 'store'])->name('people.store');
    Route::get('/people/{person}', [PeopleController::class, 'show'])->name('people.show');
    Route::get('/people/{person}/export', [PeopleController::class, 'export'])->middleware('throttle:20,1')->name('people.export');
    Route::put('/people/{person}', [PeopleController::class, 'update'])->name('people.update');
    Route::delete('/people/{person}', [PeopleController::class, 'destroy'])->name('people.destroy');
    Route::post('/people/{person}/merge', [PeopleController::class, 'merge'])->name('people.merge');
    Route::post('/people/{person}/settle', [PeopleController::class, 'settle'])->name('people.settle');

    Route::post('/trips/{trip}/people', [MemberController::class, 'attach'])->middleware('throttle:20,1')->name('trips.people.attach');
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
