<?php

namespace App\Http\Responses;

use App\Support\Landing;
use Filament\Auth\Http\Responses\Contracts\LoginResponse;
use Illuminate\Http\RedirectResponse;

/** Setelah login lewat halaman panel (termasuk verifikasi 2FA): tujuan sama dengan login situs (lihat Landing). */
class PanelLoginResponse implements LoginResponse
{
    public function toResponse($request): RedirectResponse
    {
        return redirect(Landing::afterLogin($request));
    }
}
