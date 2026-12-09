<?php

namespace App\Providers\Filament;

use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use App\Filament\Pages\Dashboard;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path('admin')
            ->login()
            // PRD §4.9 E: 2FA (aplikasi autentikator + kode pemulihan) untuk pengguna panel. Setelah login, pengguna tanpa 2FA
            // diarahkan ke halaman pemasangan dan boleh memilih "Lewati untuk sekarang" (berlaku per sesi; keputusan pemilik 2026-12-08).
            // Yang sudah memasang 2FA tetap diminta kodenya saat login.
            ->profile(isSimple: false)
            ->multiFactorAuthentication(
                [\Filament\Auth\MultiFactor\App\AppAuthentication::make()->recoverable()->brandName('UO Simulator')],
                setUpRequiredAction: \App\Filament\Auth\SetUpMultiFactorOrSkip::class,
                isRequired: fn () => (bool) config('simulator.mfa_required'),
            )
            ->multiFactorAuthenticationRequiredMiddlewareName(\App\Http\Middleware\EnsureMfaEnabledOrSkipped::class)
            ->brandName('UO Simulator · Admin')
            ->databaseNotifications()
            // PRD §4.11 E: menu dikelompokkan per alur kerja.
            ->navigationGroups(['Manajemen', 'Konten', 'Kontributor', 'Kebutuhan konten'])
            ->databaseNotificationsPolling('60s')
            // Satu tampilan dengan situs & simulator: biru merek, abu kebiruan (latar gelap = #0f1522 / kartu #172033), font & avatar lokal.
            ->colors(self::palette())
            ->font('IBM Plex Sans', url: asset('css/admin.css').'?v='.@filemtime(public_path('css/admin.css')), provider: \Filament\FontProviders\LocalFontProvider::class)
            ->monoFont('IBM Plex Mono', provider: \Filament\FontProviders\LocalFontProvider::class)
            ->defaultAvatarProvider(\App\Filament\Support\LocalAvatarProvider::class)
            ->brandLogo(fn () => new \Illuminate\Support\HtmlString('<span class="uo-brand"><span class="mark" aria-hidden="true"><i class="f"></i><i></i><i></i><i class="y"></i></span><span class="tx">UO Simulator</span><span class="tag">'.(auth()->user()?->isAdmin() === false ? 'Kontributor' : 'Admin').'</span></span>'))
            ->brandLogoHeight('2rem')
            ->favicon(asset('favicon.ico'))
            ->navigationItems([
                // Paling atas: panel hanya alat kerja; beranda pengguna tetap simulator (tab Kontribusi, unduh ekstensi).
                \Filament\Navigation\NavigationItem::make('Beranda simulator')->url('/')->icon('heroicon-o-home')->sort(-20),
                \Filament\Navigation\NavigationItem::make('Unduh ekstensi & panduan')->url('/kontribusi/ekstensi')->icon('heroicon-o-arrow-down-tray')->sort(-19),
            ])
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\Filament\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\Filament\Pages')
            ->pages([
                Dashboard::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\Filament\Widgets')
            ->widgets([])
            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                AuthenticateSession::class,
                ShareErrorsFromSession::class,
                VerifyCsrfToken::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([
                Authenticate::class,
            ]);
    }

    /** Palet Filament dari token situs: primary-600 = #163f94 (tombol terang), 500 = #2b4fa8 (tombol gelap), 400 = #7ea6ff (tautan gelap). */
    private static function palette(): array
    {
        $hex = fn (array $p) => array_map(fn ($c) => Color::convertToOklch($c), $p);

        return [
            'primary' => $hex([50 => '#eef3fc', 100 => '#dce6f9', 200 => '#b9cdf2', 300 => '#8eaee8', 400 => '#7ea6ff', 500 => '#2b4fa8',
                600 => '#163f94', 700 => '#12347c', 800 => '#0e2a66', 900 => '#0c2252', 950 => '#081733']),
            'gray' => $hex([50 => '#f5f7fb', 100 => '#eef1f6', 200 => '#dde2ec', 300 => '#c4ccdb', 400 => '#9aa6bd', 500 => '#5d6982',
                600 => '#4d5870', 700 => '#364159', 800 => '#2a3550', 900 => '#172033', 950 => '#0f1522']),
        ];
    }
}
