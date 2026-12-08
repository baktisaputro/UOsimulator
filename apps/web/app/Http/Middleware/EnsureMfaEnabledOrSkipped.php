<?php

namespace App\Http\Middleware;

use App\Filament\Auth\SetUpMultiFactorOrSkip;
use Closure;
use Filament\Auth\MultiFactor\MultiFactorChallenge;
use Filament\Facades\Filament;
use Illuminate\Http\Request;

/**
 * Pengganti EnsureMultiFactorAuthenticationIsEnabled: pengguna panel tanpa 2FA tetap diarahkan ke halaman
 * pemasangan setelah login, tetapi boleh memilih "Lewati untuk sekarang" (berlaku sampai sesi berakhir).
 * Pengguna yang sudah memasang 2FA tetap diminta kodenya saat login (tantangan login Filament, tidak terpengaruh).
 */
class EnsureMfaEnabledOrSkipped
{
    public function handle(Request $request, Closure $next): mixed
    {
        if (MultiFactorChallenge::make()->hasEnabledProviders(Filament::auth()->user())
            || $request->session()->get(SetUpMultiFactorOrSkip::SESSION_KEY) === Filament::auth()->id()) {
            return $next($request);
        }

        return redirect()->guest(Filament::getSetUpRequiredMultiFactorAuthenticationUrl());
    }
}
