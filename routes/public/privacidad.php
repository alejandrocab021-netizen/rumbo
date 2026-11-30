<?php

use App\Http\Controllers\Privacidad\PublicNoticeController;
use Illuminate\Support\Facades\Route;

// Aviso de privacidad vigente del centro (por subdominio), sin sesión.
Route::get('aviso-de-privacidad', [PublicNoticeController::class, 'show'])->name('privacy.public');
Route::get('aviso-de-privacidad/pdf', [PublicNoticeController::class, 'pdf'])->name('privacy.public.pdf');
