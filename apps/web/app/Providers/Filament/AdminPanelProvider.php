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
            // PRD §4.9 E: 2FA (aplikasi autentikator + kode pemulihan) wajib untuk semua pengguna panel (admin & penyusun).
            ->profile(isSimple: false)
            ->multiFactorAuthentication(
                [\Filament\Auth\MultiFactor\App\AppAuthentication::make()->recoverable()->brandName('UO Simulator')],
                isRequired: fn () => (bool) config('simulator.mfa_required'),
            )
            ->brandName('UO Simulator · Admin')
            ->databaseNotifications()
            // PRD §4.11 E: menu dikelompokkan per alur kerja.
            ->navigationGroups(['Manajemen', 'Konten', 'Kontributor', 'Kebutuhan konten'])
            ->databaseNotificationsPolling('60s')
            ->colors(['primary' => Color::Blue])
            ->navigationItems([
                \Filament\Navigation\NavigationItem::make('Buka simulator')->url('/')->icon('heroicon-o-play')->sort(99),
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
}
