<?php

use App\Http\Controllers\AppApiController as A;
use App\Http\Controllers\NotificationController as N;
use App\Http\Controllers\SimulatorController as S;
use Illuminate\Support\Facades\Route;

// API v1 untuk aplikasi (prefix /api/v1, docs/migrasi-nsh.md §4): tanpa sesi, cookie, atau CSRF; token Bearer per perangkat.
// Rute data simulator sengaja memakai controller yang sama dengan /api/* web agar bentuk responsnya identik.
Route::post('/masuk', [A::class, 'login'])->middleware('throttle:'.config('simulator.auth_per_minute').',1');
Route::post('/daftar', [A::class, 'register'])->middleware('throttle:'.config('simulator.auth_per_minute').',1');

Route::middleware('app.auth')->group(function () {
    Route::post('/keluar', [A::class, 'logout']);
    Route::get('/saya', [A::class, 'me'])->middleware('throttle:60,1');
    Route::get('/perangkat', [A::class, 'devices'])->middleware('throttle:30,1');
    Route::delete('/perangkat/{id}', [A::class, 'revokeDevice'])->whereNumber('id')->middleware('throttle:30,1');
    Route::get('/mata-kuliah', [A::class, 'courses'])->middleware('throttle:30,1');
    Route::put('/mata-kuliah', [A::class, 'updateCourses'])->middleware('throttle:20,1');

    Route::get('/bootstrap', [S::class, 'bootstrap'])->middleware('throttle:60,1');
    Route::get('/bank/{code}', [S::class, 'bank'])->middleware('throttle:120,1');
    Route::get('/attempts/{id}', [S::class, 'attempt'])->middleware('throttle:120,1');
    Route::post('/attempts', [S::class, 'storeAttempt'])->middleware('throttle:60,1');
    Route::post('/kemudahan', [S::class, 'storeEase'])->middleware('throttle:20,1');
    Route::put('/active', [S::class, 'putActive'])->middleware('throttle:240,1');
    Route::delete('/active', [S::class, 'deleteActive'])->middleware('throttle:60,1');
    Route::delete('/active/{id}', [S::class, 'deleteSession'])->whereNumber('id')->middleware('throttle:60,1');
    Route::post('/active/{id}/ambil', [S::class, 'takeSession'])->whereNumber('id')->middleware('throttle:30,1');
    Route::put('/favorit/{code}', [S::class, 'putFavorite'])->middleware('throttle:60,1');

    Route::get('/pemberitahuan', [N::class, 'api'])->middleware('throttle:60,1');
    Route::post('/pemberitahuan/baca-semua', [N::class, 'readAll'])->middleware('throttle:30,1');
    Route::post('/pemberitahuan/{id}/baca', [N::class, 'read'])->where('id', '[0-9a-f\-]{36}|a[0-9]+')->middleware('throttle:120,1');
    Route::delete('/pemberitahuan/{id}', [N::class, 'destroy'])->where('id', '[0-9a-f\-]{36}|a[0-9]+')->middleware('throttle:60,1');
});

Route::fallback(fn () => response()->json(['ok' => false, 'error' => 'tidak_ada', 'message' => 'Endpoint tidak ada.'], 404));
