<?php

use App\Http\Controllers\Medico\MedicoController;
use Illuminate\Support\Facades\Route;

/*
| Accesos del médico (parte del módulo Residencia). Las acciones clínicas viven en el
| expediente (routes/modules/residentes.php); aquí solo están las listas de trabajo del médico.
*/
Route::middleware('module:residencia')->prefix('medico')->name('medico.')->group(function () {
    Route::get('pacientes', [MedicoController::class, 'patients'])->name('patients');
    Route::get('pendientes', [MedicoController::class, 'pending'])->name('pending');
    Route::get('consultas', [MedicoController::class, 'consultations'])->name('consultations');
    Route::get('recetas', [MedicoController::class, 'prescriptions'])->name('prescriptions');
});
