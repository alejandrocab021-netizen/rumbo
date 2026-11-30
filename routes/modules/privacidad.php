<?php

use App\Http\Controllers\Privacidad\ArcoRequestController;
use App\Http\Controllers\Privacidad\AuditLogController;
use App\Http\Controllers\Privacidad\PrivacyController;
use App\Http\Controllers\Privacidad\PrivacyNoticeController;
use Illuminate\Support\Facades\Route;

/*
| Privacidad y datos personales (LFPDPPP). Permisos: privacy.view / privacy.manage
| (se revisan en cada acción del controlador).
*/
Route::prefix('privacidad')->name('privacy.')->group(function () {
    Route::get('/', [PrivacyController::class, 'index'])->name('index');
    Route::put('medidas', [PrivacyController::class, 'updateMeasures'])->name('measures.update');
    Route::get('consentimiento/formato', [PrivacyController::class, 'consentForm'])->name('consent.form');

    Route::get('bitacora', [AuditLogController::class, 'index'])->name('log.index');
    Route::get('bitacora/exportar', [AuditLogController::class, 'export'])->name('log.export');

    Route::get('aviso', [PrivacyNoticeController::class, 'index'])->name('notices.index');
    Route::post('aviso', [PrivacyNoticeController::class, 'store'])->name('notices.store');
    Route::get('aviso/{notice}', [PrivacyNoticeController::class, 'show'])->whereNumber('notice')->name('notices.show');
    Route::get('aviso/{notice}/editar', [PrivacyNoticeController::class, 'edit'])->whereNumber('notice')->name('notices.edit');
    Route::put('aviso/{notice}', [PrivacyNoticeController::class, 'update'])->whereNumber('notice')->name('notices.update');
    Route::post('aviso/{notice}/publicar', [PrivacyNoticeController::class, 'publish'])->whereNumber('notice')->name('notices.publish');
    Route::get('aviso/{notice}/pdf', [PrivacyNoticeController::class, 'pdf'])->whereNumber('notice')->name('notices.pdf');

    Route::get('arco/nueva', [ArcoRequestController::class, 'create'])->name('arco.create');
    Route::post('arco', [ArcoRequestController::class, 'store'])->name('arco.store');
    Route::get('arco/{arco}', [ArcoRequestController::class, 'show'])->whereNumber('arco')->name('arco.show');
    Route::put('arco/{arco}', [ArcoRequestController::class, 'update'])->whereNumber('arco')->name('arco.update');
    Route::post('arco/{arco}/revocar-consentimiento', [ArcoRequestController::class, 'revokeConsent'])->whereNumber('arco')->name('arco.revoke');
});
