<?php

use App\Http\Controllers\Inventario\AssetController;
use App\Http\Controllers\Inventario\CategoryController;
use App\Http\Controllers\Inventario\ItemController;
use App\Http\Controllers\Inventario\MovementController;
use Illuminate\Support\Facades\Route;

/*
| Módulo Inventario: consumibles por lote (medicamentos, alimentos...) y activos (herramientas, equipo).
| Se carga dentro del grupo auth + tenant + 2fa. Los modelos se buscan en cada controlador
| (con el filtro del centro activo), no con route model binding.
*/
Route::middleware('module:inventario')->prefix('inventario')->name('inventario.')->group(function () {
    Route::get('/', [ItemController::class, 'index'])->name('index');
    Route::post('articulos', [ItemController::class, 'store'])->name('items.store');
    Route::get('articulos/{item}', [ItemController::class, 'show'])->whereNumber('item')->name('items.show');
    Route::put('articulos/{item}', [ItemController::class, 'update'])->whereNumber('item')->name('items.update');

    Route::post('articulos/{item}/entradas', [MovementController::class, 'receive'])->whereNumber('item')->name('items.receive');
    Route::post('articulos/{item}/salidas', [MovementController::class, 'dispense'])->whereNumber('item')->name('items.dispense');

    Route::get('activos', [AssetController::class, 'index'])->name('assets.index');
    Route::post('activos', [AssetController::class, 'store'])->name('assets.store');
    Route::get('activos/{asset}', [AssetController::class, 'show'])->whereNumber('asset')->name('assets.show');
    Route::put('activos/{asset}', [AssetController::class, 'update'])->whereNumber('asset')->name('assets.update');
    Route::post('activos/{asset}/estado', [AssetController::class, 'changeStatus'])->whereNumber('asset')->name('assets.status');

    Route::get('categorias', [CategoryController::class, 'index'])->name('categories.index');
    Route::post('categorias', [CategoryController::class, 'store'])->name('categories.store');
    Route::put('categorias/{category}', [CategoryController::class, 'update'])->whereNumber('category')->name('categories.update');
});
