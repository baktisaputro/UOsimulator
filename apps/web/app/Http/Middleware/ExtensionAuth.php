<?php

namespace App\Http\Middleware;

use App\Models\ExtensionToken;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/** API ekstensi: autentikasi dengan token sambungan (Bearer), tanpa sesi/cookie. */
class ExtensionAuth
{
    public function handle(Request $request, Closure $next): Response
    {
        $token = ExtensionToken::findActive((string) $request->bearerToken());
        $user = $token?->user;
        if (! $token || ! $user || ! $user->isAuthor()) {
            return response()->json(['ok' => false, 'error' => 'sambungan', 'message' => 'Sambungan ekstensi tidak berlaku lagi. Sambungkan ulang akun Anda dari tab Kontribusi.'], 401);
        }
        if (! $token->last_used_at || $token->last_used_at->lt(now()->subMinute())) {
            $token->forceFill(['last_used_at' => now()])->saveQuietly();
        }
        Auth::setUser($user);
        $request->attributes->set('extension_token', $token);

        return $next($request);
    }
}
