<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Str;

/**
 * Pengenal perangkat belajar (PRD §4.9 A): string acak di cookie first-party, dibuat sekali per browser.
 * Bukan sidik jari: tidak diturunkan dari ciri perangkat. Disimpan di atribut request 'device_id'.
 */
class DeviceId
{
    public const COOKIE = 'uo_dev';

    public function handle(Request $request, Closure $next)
    {
        $id = (string) $request->cookie(self::COOKIE);
        $new = ! preg_match('/^[A-Za-z0-9]{24}$/', $id);
        if ($new) {
            $id = Str::random(24);
        }
        $request->attributes->set('device_id', $id);
        $response = $next($request);
        if ($new) {
            $response->headers->setCookie(Cookie::make(self::COOKIE, $id, 60 * 24 * 730, '/', null, $request->isSecure(), true, false, 'lax'));
        }

        return $response;
    }
}
