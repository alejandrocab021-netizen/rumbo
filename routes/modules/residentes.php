<?php

use App\Http\Controllers\Residentes\AdmissionController;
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

        // Ingreso y agenda: requisitos, fotos, familiares, citas médicas, toxicológicos, asuntos externos y cargos.
        Route::prefix('ingreso')->name('intake.')->group(function () {
            Route::get('/', [AdmissionController::class, 'show'])->name('show');
            Route::post('requisitos/{requirement}', [AdmissionController::class, 'updateRequirement'])->whereNumber('requirement')->name('requirements.update');
            Route::post('fotos', [AdmissionController::class, 'storePhotos'])->name('photos.store');
            Route::get('archivos/{photo}', [AdmissionController::class, 'file'])->whereNumber('photo')->name('file');
            Route::put('familiares', [AdmissionController::class, 'updateFamily'])->name('family.update');
            Route::post('citas', [AdmissionController::class, 'storeAppointment'])->name('appointments.store');
            Route::put('citas/{appointment}', [AdmissionController::class, 'updateAppointment'])->whereNumber('appointment')->name('appointments.update');
            Route::post('toxicologicos', [AdmissionController::class, 'storeTest'])->name('tests.store');
            Route::post('toxicologicos/{test}/resultado', [AdmissionController::class, 'recordTest'])->whereNumber('test')->name('tests.record');
            Route::post('toxicologicos/{test}/cancelar', [AdmissionController::class, 'cancelTest'])->whereNumber('test')->name('tests.cancel');
            Route::get('toxicologicos/{test}/foto', [AdmissionController::class, 'testPhoto'])->whereNumber('test')->name('tests.photo');
            Route::post('asuntos', [AdmissionController::class, 'storeOuting'])->name('outings.store');
            Route::put('asuntos/{outing}', [AdmissionController::class, 'updateOuting'])->whereNumber('outing')->name('outings.update');
            Route::post('asuntos/{outing}/estado', [AdmissionController::class, 'outingStatus'])->whereNumber('outing')->name('outings.status');
            Route::put('cargos/{charge}', [AdmissionController::class, 'updateCharge'])->whereNumber('charge')->name('charges.update');
            Route::post('cargos/{charge}/pago', [AdmissionController::class, 'payCharge'])->whereNumber('charge')->name('charges.pay');
        });

        Route::put('historia-medica', [MedicalHistoryController::class, 'update'])->name('medical-history.update');

        Route::post('medicacion', [MedicationController::class, 'store'])->name('medication.store');
        Route::post('medicacion/{prescription}/suspender', [MedicationController::class, 'suspend'])->whereNumber('prescription')->name('medication.suspend');
        Route::post('medicacion/{prescription}/surtir', [MedicationController::class, 'dispense'])->whereNumber('prescription')->name('medication.dispense');
        Route::post('medicacion/{prescription}/administraciones', [MedicationController::class, 'administer'])->whereNumber('prescription')->name('medication.administer');
    });
});
