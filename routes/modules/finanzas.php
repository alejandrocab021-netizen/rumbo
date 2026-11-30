<?php

use App\Http\Controllers\Finanzas\AssetController;
use App\Http\Controllers\Finanzas\BudgetController;
use App\Http\Controllers\Finanzas\ClosureController;
use App\Http\Controllers\Finanzas\FinanceController;
use App\Http\Controllers\Finanzas\MovementController;
use App\Http\Controllers\Finanzas\ReceiptController;
use Illuminate\Support\Facades\Route;

/*
| Módulo Finanzas y patrimonio. Se carga dentro del grupo auth + tenant + 2fa.
| Los modelos se buscan en cada controlador (con el filtro del centro activo), no con
| route model binding, para que el filtro por centro ya esté aplicado.
*/
Route::middleware('module:finanzas')->prefix('finanzas')->name('finanzas.')->group(function () {
    Route::get('/', [FinanceController::class, 'index'])->name('index');
    Route::get('exportar', [FinanceController::class, 'export'])->name('export');

    Route::get('movimientos/nuevo', [MovementController::class, 'create'])->name('movements.create');
    Route::post('movimientos', [MovementController::class, 'store'])->name('movements.store');
    Route::get('movimientos/{movement}/editar', [MovementController::class, 'edit'])->whereNumber('movement')->name('movements.edit');
    Route::put('movimientos/{movement}', [MovementController::class, 'update'])->whereNumber('movement')->name('movements.update');
    Route::post('movimientos/{movement}/cancelar', [MovementController::class, 'cancel'])->whereNumber('movement')->name('movements.cancel');
    Route::get('movimientos/{movement}/comprobante', [MovementController::class, 'attachment'])->whereNumber('movement')->name('movements.attachment');

    Route::get('recibos', [ReceiptController::class, 'index'])->name('receipts.index');
    Route::get('recibos/{receipt}/pdf', [ReceiptController::class, 'pdf'])->whereNumber('receipt')->name('receipts.pdf');
    Route::post('recibos/{receipt}/cancelar', [ReceiptController::class, 'cancel'])->whereNumber('receipt')->name('receipts.cancel');

    Route::get('presupuesto', [BudgetController::class, 'edit'])->name('budget.edit');
    Route::put('presupuesto', [BudgetController::class, 'update'])->name('budget.update');

    Route::get('cierres', [ClosureController::class, 'index'])->name('closures.index');
    Route::post('cierres', [ClosureController::class, 'store'])->name('closures.store');
    Route::get('cierres/{closure}', [ClosureController::class, 'show'])->whereNumber('closure')->name('closures.show');
    Route::get('cierres/{closure}/pdf', [ClosureController::class, 'pdf'])->whereNumber('closure')->name('closures.pdf');
    Route::post('cierres/{closure}/firmar', [ClosureController::class, 'sign'])->whereNumber('closure')
        ->middleware('throttle:6,1')->name('closures.sign');

    Route::get('patrimonio', [AssetController::class, 'index'])->name('assets.index');
    Route::post('patrimonio', [AssetController::class, 'store'])->name('assets.store');
    Route::put('patrimonio/{asset}', [AssetController::class, 'update'])->whereNumber('asset')->name('assets.update');
});
