<?php

use App\Http\Controllers\Personal\AccountController;
use App\Http\Controllers\Personal\AgreementController;
use App\Http\Controllers\Personal\StaffController;
use App\Http\Controllers\Personal\StaffEventController;
use App\Http\Controllers\Personal\StaffExitController;
use Illuminate\Support\Facades\Route;

/*
| Personal y voluntariado. Cuentas de acceso va fuera del middleware de módulo:
| Administración debe poder gestionar accesos aunque el módulo esté desactivado.
*/
Route::prefix('personal/cuentas')->name('personal.accounts.')->group(function () {
    Route::get('/', [AccountController::class, 'index'])->name('index');
    Route::put('{membership}', [AccountController::class, 'update'])->whereNumber('membership')->name('update');
    Route::post('{membership}/desactivar', [AccountController::class, 'deactivate'])->whereNumber('membership')->name('deactivate');
    Route::post('{membership}/reactivar', [AccountController::class, 'reactivate'])->whereNumber('membership')->name('reactivate');
});

Route::middleware('module:personal')->prefix('personal')->name('personal.')->group(function () {
    Route::get('/', [StaffController::class, 'index'])->name('index');
    Route::get('nuevo', [StaffController::class, 'create'])->name('create');
    Route::post('/', [StaffController::class, 'store'])->name('store');

    Route::post('eventos', [StaffEventController::class, 'store'])->name('events.store');
    Route::put('eventos/{event}', [StaffEventController::class, 'update'])->whereNumber('event')->name('events.update');
    Route::delete('eventos/{event}', [StaffEventController::class, 'destroy'])->whereNumber('event')->name('events.destroy');

    Route::post('convenios', [AgreementController::class, 'store'])->name('agreements.store');
    Route::post('convenios/{agreement}', [AgreementController::class, 'update'])->whereNumber('agreement')->name('agreements.update');
    Route::delete('convenios/{agreement}', [AgreementController::class, 'destroy'])->whereNumber('agreement')->name('agreements.destroy');
    Route::get('convenios/{agreement}/documento', [AgreementController::class, 'document'])->whereNumber('agreement')->name('agreements.document');

    Route::get('{staffMember}', [StaffController::class, 'show'])->whereNumber('staffMember')->name('show');
    Route::post('{staffMember}/baja', [StaffExitController::class, 'store'])->whereNumber('staffMember')->name('exit.store');
    Route::post('{staffMember}/baja/aprobar', [StaffExitController::class, 'approve'])->whereNumber('staffMember')->name('exit.approve');
    Route::post('{staffMember}/baja/rechazar', [StaffExitController::class, 'reject'])->whereNumber('staffMember')->name('exit.reject');
});
