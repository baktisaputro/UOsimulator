<?php

namespace App\Filament\Support;

use Filament\AvatarProviders\Contracts\AvatarProvider;
use Filament\Facades\Filament;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;

/**
 * Avatar inisial yang dibuat di server (SVG data URI), sama dengan avatar kuning di situs dan simulator.
 * Pengganti UiAvatarsProvider bawaan Filament yang mengirim nama pengguna ke ui-avatars.com (pihak ketiga).
 */
class LocalAvatarProvider implements AvatarProvider
{
    public function get(Model|Authenticatable $record): string
    {
        $name = trim((string) Filament::getNameForDefaultAvatar($record));
        $initial = htmlspecialchars(mb_strtoupper(mb_substr(preg_replace('/^[^\p{L}\p{N}]+/u', '', $name) ?: '?', 0, 1)), ENT_XML1);
        $svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 32 32"><circle cx="16" cy="16" r="16" fill="#ffc928"/>'
            .'<text x="16" y="21.5" text-anchor="middle" font-family="IBM Plex Sans,system-ui,sans-serif" font-size="15" font-weight="700" fill="#1b1b1b">'.$initial.'</text></svg>';

        return 'data:image/svg+xml;base64,'.base64_encode($svg);
    }
}
