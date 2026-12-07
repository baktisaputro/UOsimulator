<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\ContributorController;
use App\Http\Controllers\EnrolmentController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\SimulatorController;
use Illuminate\Support\Facades\Route;

// Tamu: landing page publik; sudah login: simulator.
Route::get('/', [SimulatorController::class, 'page'])->middleware('device');
// Beranda publik (PRD §4.14): indeks MK berversi dan sinyal pencarian tanpa hasil.
Route::get('/mk-indeks.json', [\App\Http\Controllers\CatalogController::class, 'index'])->middleware('throttle:60,1');
Route::post('/cari-kosong', [\App\Http\Controllers\CatalogController::class, 'miss'])->middleware('throttle:20,1');
Route::get('/syarat', [ContributorController::class, 'doc'])->defaults('which', 'syarat');
Route::get('/perjanjian-kontributor', [ContributorController::class, 'doc'])->defaults('which', 'perjanjian');

Route::middleware('guest')->group(function () {
    Route::get('/masuk', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/masuk', [AuthController::class, 'login'])->middleware('throttle:'.config('simulator.auth_per_minute').',1');
    Route::get('/daftar', [AuthController::class, 'showRegister']);
    Route::post('/daftar', [AuthController::class, 'register'])->middleware('throttle:'.config('simulator.auth_per_minute').',1');
});

Route::middleware('auth')->group(function () {
    Route::post('/keluar', [AuthController::class, 'logout']);
    Route::get('/mata-kuliah', [EnrolmentController::class, 'edit']);
    Route::post('/mata-kuliah', [EnrolmentController::class, 'update']);
    Route::post('/permintaan', [EnrolmentController::class, 'request'])->middleware('throttle:20,1');
    Route::get('/profil', [ProfileController::class, 'edit']);
    Route::post('/profil', [ProfileController::class, 'update']);

    // PRD §4.5: kontributor & ekstensi
    Route::get('/kontribusi', [ContributorController::class, 'index']);
    Route::post('/kontribusi', [ContributorController::class, 'apply'])->middleware('throttle:10,1');
    Route::post('/kontribusi/izin', [ContributorController::class, 'withdrawConsent']);
    Route::post('/kontribusi/cakupan', [ContributorController::class, 'requestScope'])->middleware('throttle:20,1');
    Route::post('/kontribusi/perjanjian', [ContributorController::class, 'acceptAgreement']);
    Route::get('/kontribusi/ekstensi', [ContributorController::class, 'extension']);
    Route::get('/kontribusi/ekstensi/unduh/{version}', [ContributorController::class, 'download'])
        ->where('version', '[0-9][0-9A-Za-z.\-]*')->middleware('throttle:20,1');
    Route::post('/pemberitahuan/{id}/baca', [ContributorController::class, 'readNotice'])->whereUuid('id');

    // Verifikasi email (aktif bila UO_VERIFY_EMAIL=true, butuh SMTP produksi)
    Route::get('/email/verifikasi', [AuthController::class, 'verifyNotice'])->name('verification.notice');
    Route::get('/email/verifikasi/{id}/{hash}', [AuthController::class, 'verify'])->middleware(['signed', 'throttle:6,1'])->name('verification.verify');
    Route::post('/email/verifikasi', [AuthController::class, 'resendVerification'])->middleware('throttle:3,1')->name('verification.send');

    Route::prefix('api')->middleware('device')->group(function () {
        Route::get('/bootstrap', [SimulatorController::class, 'bootstrap']);
        Route::get('/bank/{code}', [SimulatorController::class, 'bank']);
        Route::get('/attempts/{id}', [SimulatorController::class, 'attempt']);
        Route::post('/attempts', [SimulatorController::class, 'storeAttempt'])->middleware('throttle:60,1');
        Route::post('/kemudahan', [SimulatorController::class, 'storeEase'])->middleware('throttle:20,1');
        Route::put('/active', [SimulatorController::class, 'putActive'])->middleware('throttle:240,1');
        Route::delete('/active', [SimulatorController::class, 'deleteActive']);
        Route::delete('/active/{id}', [SimulatorController::class, 'deleteSession'])->whereNumber('id');
        Route::post('/active/{id}/ambil', [SimulatorController::class, 'takeSession'])->whereNumber('id')->middleware('throttle:30,1');
        Route::post('/client-log', [SimulatorController::class, 'clientLog'])->middleware('throttle:20,1');
    });
});
