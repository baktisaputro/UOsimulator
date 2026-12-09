<?php

use App\Http\Controllers\ExtensionApiController;
use Illuminate\Support\Facades\Route;

// API ekstensi (prefix /api/ekstensi): tanpa sesi, cookie, atau CSRF; autentikasi token sambungan.
Route::middleware(['extension.auth'])->group(function () {
    Route::get('/saya', [ExtensionApiController::class, 'me'])->middleware('throttle:60,1');
    Route::post('/soal', [ExtensionApiController::class, 'submit'])->middleware('throttle:20,1');
    Route::delete('/sambungan', [ExtensionApiController::class, 'disconnect'])->middleware('throttle:20,1');
});
