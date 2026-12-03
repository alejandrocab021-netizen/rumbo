<?php

use App\Http\Controllers\Residentes\BedController;
use App\Http\Controllers\Residentes\ClinicalSessionController;
use App\Http\Controllers\Residentes\MedicalHistoryController;
use App\Http\Controllers\Residentes\MedicationController;
use App\Http\Controllers\Residentes\ResidentController;
use App\Http\Controllers\Residentes\TreatmentPlanController;
use Illuminate\Support\Facades\Route;

/*
| Módulo Residencia: residentes, expediente, sesiones, medicación, áreas y camas.
| Se carga dentro del grupo auth + tenant + 2fa (routes/web.php).
*/
Route::middleware('module:residencia')->prefix('residentes')->name('residentes.')->group(function () {
    Route::get('/', [ResidentController::class, 'index'])->name('index');
    Route::get('nuevo', [ResidentController::class, 'create'])->name('create');
    Route::post('/', [ResidentController::class, 'store'])->name('store');

    // Tomas del día de todos los residentes (médico y administración).
    Route::get('medicacion', [MedicationController::class, 'today'])->name('medication.today');

    // Áreas y camas
    Route::get('camas', [BedController::class, 'index'])->name('beds.index');
    Route::post('camas', [BedController::class, 'storeBed'])->name('beds.store');
    Route::put('camas/{bed}', [BedController::class, 'updateBed'])->whereNumber('bed')->name('beds.update');
    Route::delete('camas/{bed}', [BedController::class, 'destroyBed'])->whereNumber('bed')->name('beds.destroy');
    Route::post('camas/areas', [BedController::class, 'storeArea'])->name('areas.store');
    Route::put('camas/areas/{area}', [BedController::class, 'updateArea'])->whereNumber('area')->name('areas.update');
    Route::delete('camas/areas/{area}', [BedController::class, 'destroyArea'])->whereNumber('area')->name('areas.destroy');

    Route::prefix('{resident}')->whereNumber('resident')->group(function () {
        Route::get('/', [ResidentController::class, 'show'])->name('show');
        Route::put('asignacion', [ResidentController::class, 'updateAssignment'])->name('assignment');
        Route::post('egreso', [ResidentController::class, 'discharge'])->name('discharge');
        Route::get('foto', [ResidentController::class, 'photo'])->name('photo');
        Route::get('ficha', [ResidentController::class, 'sheet'])->name('sheet');
        Route::get('consentimientos/{consent}/firma', [ResidentController::class, 'signature'])->whereNumber('consent')->name('signature');

        Route::get('sesiones/nueva', [ClinicalSessionController::class, 'create'])->name('sessions.create');
        Route::post('sesiones', [ClinicalSessionController::class, 'store'])->name('sessions.store');
        Route::get('sesiones/{session}', [ClinicalSessionController::class, 'show'])->whereNumber('session')->name('sessions.show');

        Route::post('plan', [TreatmentPlanController::class, 'store'])->name('plan.store');
        Route::put('plan/{item}', [TreatmentPlanController::class, 'update'])->whereNumber('item')->name('plan.update');
        Route::delete('plan/{item}', [TreatmentPlanController::class, 'destroy'])->whereNumber('item')->name('plan.destroy');

        Route::put('historia-medica', [MedicalHistoryController::class, 'update'])->name('medical-history.update');

        Route::post('medicacion', [MedicationController::class, 'store'])->name('medication.store');
        Route::post('medicacion/{prescription}/suspender', [MedicationController::class, 'suspend'])->whereNumber('prescription')->name('medication.suspend');
        Route::post('medicacion/{prescription}/surtir', [MedicationController::class, 'dispense'])->whereNumber('prescription')->name('medication.dispense');
        Route::post('medicacion/{prescription}/administraciones', [MedicationController::class, 'administer'])->whereNumber('prescription')->name('medication.administer');
    });
});
