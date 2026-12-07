<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->redirectGuestsTo('/masuk');
        $middleware->redirectUsersTo('/');
        // Pengenal perangkat belajar (PRD §4.9 A) bukan rahasia; tidak dienkripsi agar tetap stabil.
        $middleware->encryptCookies(except: [\App\Http\Middleware\DeviceId::COOKIE]);
        $middleware->alias(['device' => \App\Http\Middleware\DeviceId::class]);
        // PRD §4.9 E: ganti kata sandi mencabut sesi lain (hash kata sandi di sesi diperiksa tiap permintaan).
        $middleware->web(append: [\Illuminate\Session\Middleware\AuthenticateSession::class]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
