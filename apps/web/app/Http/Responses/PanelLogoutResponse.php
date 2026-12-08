<?php

namespace App\Http\Responses;

use Filament\Auth\Http\Responses\Contracts\LogoutResponse;
use Illuminate\Http\RedirectResponse;

/** Keluar dari panel kembali ke halaman masuk situs, sama dengan keluar dari situs/simulator. */
class PanelLogoutResponse implements LogoutResponse
{
    public function toResponse($request): RedirectResponse
    {
        return redirect('/masuk');
    }
}
