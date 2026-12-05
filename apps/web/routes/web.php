<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\EnrolmentController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\SimulatorController;
use Illuminate\Support\Facades\Route;

// Tamu: landing page publik; sudah login: simulator.
Route::get('/', [SimulatorController::class, 'page']);

Route::middleware('guest')->group(function () {
    Route::get('/masuk', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/masuk', [AuthController::class, 'login'])->middleware('throttle:6,1');
    Route::get('/daftar', [AuthController::class, 'showRegister']);
    Route::post('/daftar', [AuthController::class, 'register'])->middleware('throttle:6,1');
});

Route::middleware('auth')->group(function () {
    Route::post('/keluar', [AuthController::class, 'logout']);
    Route::get('/mata-kuliah', [EnrolmentController::class, 'edit']);
    Route::post('/mata-kuliah', [EnrolmentController::class, 'update']);
    Route::post('/permintaan', [EnrolmentController::class, 'request'])->middleware('throttle:20,1');
    Route::get('/profil', [ProfileController::class, 'edit']);
    Route::post('/profil', [ProfileController::class, 'update']);

    Route::prefix('api')->group(function () {
        Route::get('/bootstrap', [SimulatorController::class, 'bootstrap']);
        Route::post('/attempts', [SimulatorController::class, 'storeAttempt'])->middleware('throttle:60,1');
        Route::put('/active', [SimulatorController::class, 'putActive'])->middleware('throttle:240,1');
        Route::delete('/active', [SimulatorController::class, 'deleteActive']);
        Route::post('/client-log', [SimulatorController::class, 'clientLog'])->middleware('throttle:20,1');
    });
});
