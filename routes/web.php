<?php

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\Organization\SettingsController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/dashboard')->name('home');

/*
| Rutas de la aplicación. Todas requieren sesión, un centro activo (tenant)
| y, si está configurado, verificación en dos pasos.
| Cada módulo registra sus rutas en routes/modules/<modulo>.php (se cargan solas).
*/
Route::middleware(['auth', 'verified', 'tenant', '2fa'])->group(function () {
    Route::get('dashboard', DashboardController::class)->name('dashboard');

    Route::get('configuracion', [SettingsController::class, 'edit'])->name('organization.settings.edit');
    Route::post('configuracion', [SettingsController::class, 'update'])->name('organization.settings.update');

    foreach (glob(__DIR__.'/modules/*.php') ?: [] as $moduleRoutes) {
        require $moduleRoutes;
    }
});

/*
| Páginas públicas por centro (sin sesión), p. ej. el aviso de privacidad.
| Se cargan de routes/public/<modulo>.php.
*/
Route::middleware(['tenant:optional'])->group(function () {
    foreach (glob(__DIR__.'/public/*.php') ?: [] as $publicRoutes) {
        require $publicRoutes;
    }
});

require __DIR__.'/settings.php';
