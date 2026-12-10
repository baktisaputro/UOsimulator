<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        then: function () {
            // Cek pembaruan ekstensi: berkas publik ber-Cache-Control public, jadi tanpa grup web (tanpa sesi & cookie).
            \Illuminate\Support\Facades\Route::middleware('throttle:60,1')
                ->get('/ekstensi/versi.json', [\App\Http\Controllers\ContributorController::class, 'extensionVersions']);
            \Illuminate\Support\Facades\Route::prefix('api/ekstensi')
                ->middleware([\Illuminate\Routing\Middleware\SubstituteBindings::class])
                ->group(base_path('routes/ekstensi.php'));
            \Illuminate\Support\Facades\Route::prefix('api/v1')
                ->middleware([\App\Http\Middleware\ForceJson::class, \Illuminate\Routing\Middleware\SubstituteBindings::class])
                ->group(base_path('routes/app-v1.php'));
        },
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->redirectGuestsTo('/masuk');
        $middleware->redirectUsersTo('/');
        // Pengenal perangkat belajar (PRD §4.9 A) bukan rahasia; tidak dienkripsi agar tetap stabil.
        $middleware->encryptCookies(except: [\App\Http\Middleware\DeviceId::COOKIE]);
        $middleware->alias(['device' => \App\Http\Middleware\DeviceId::class, 'extension.auth' => \App\Http\Middleware\ExtensionAuth::class, 'app.auth' => \App\Http\Middleware\AppAuth::class,
            'throttle' => \App\Http\Middleware\RouteThrottle::class]);
        // Token API (aplikasi, ekstensi) diperiksa sebelum pembatas laju, agar kuota dihitung per pengguna, bukan per IP.
        $middleware->prependToPriorityList(\Illuminate\Routing\Middleware\ThrottleRequests::class, \App\Http\Middleware\AppAuth::class);
        $middleware->prependToPriorityList(\Illuminate\Routing\Middleware\ThrottleRequests::class, \App\Http\Middleware\ExtensionAuth::class);
        $middleware->prependToPriorityList(\Illuminate\Routing\Middleware\ThrottleRequests::class, \App\Http\Middleware\RouteThrottle::class);
        // PRD §4.9 E: ganti kata sandi mencabut sesi lain (hash kata sandi di sesi diperiksa tiap permintaan).
        $middleware->web(append: [\Illuminate\Session\Middleware\AuthenticateSession::class]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
