<?php

namespace App\Http\Middleware;

use App\Models\AppToken;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * API v1: autentikasi Bearer token aplikasi, tanpa sesi/cookie/CSRF. Mengisi atribut device_id dari token
 * sehingga controller simulator (sesi per perangkat, /active) berperilaku sama seperti di web.
 */
class AppAuth
{
    public function handle(Request $request, Closure $next): Response
    {
        $token = AppToken::findActive((string) $request->bearerToken());
        if (! $token) {
            return response()->json(['ok' => false, 'error' => 'token', 'message' => 'Sesi aplikasi berakhir. Silakan masuk lagi.'], 401);
        }
        if (! $token->last_used_at || $token->last_used_at->lt(now()->subMinute())) {
            $token->forceFill(['last_used_at' => now()])->saveQuietly();
        }
        Auth::setUser($token->user);
        $request->attributes->set('device_id', $token->device_id);
        $request->attributes->set('app_token', $token);

        return $next($request);
    }
}
