<?php

namespace App\Filament\Auth;

use Filament\Actions\Action;
use Filament\Auth\MultiFactor\Pages\SetUpRequiredMultiFactorAuthentication;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\Log;

/** Halaman pemasangan 2FA setelah login, dengan tombol "Lewati untuk sekarang" (pemasangan 2FA opsional). */
class SetUpMultiFactorOrSkip extends SetUpRequiredMultiFactorAuthentication
{
    public const SESSION_KEY = 'uo_mfa_setup_skipped';

    public function mount(): void
    {
        if (session(self::SESSION_KEY) === Filament::auth()->id() && ! $this->isEnabled()) {
            redirect()->intended(Filament::getUrl());

            return;
        }
        parent::mount();
    }

    public function getSubheading(): string
    {
        return 'Disarankan: pasang aplikasi autentikator agar akun panel tetap aman walau kata sandi bocor. Anda juga bisa melewatinya sekarang dan memasangnya kapan saja dari Profil.';
    }

    public function getFooterActions(): array
    {
        return [...parent::getFooterActions(), $this->skipAction()];
    }

    public function skipAction(): Action
    {
        return $this->getSkipAction();
    }

    public function getSkipAction(): Action
    {
        return Action::make('skip')
            ->label('Lewati untuk sekarang')
            ->color('gray')
            ->outlined()
            ->visible(fn (): bool => ! $this->isEnabled())
            ->action(function () {
                session([self::SESSION_KEY => Filament::auth()->id()]);
                Log::info('Pemasangan 2FA panel dilewati', ['user_id' => Filament::auth()->id()]);

                return redirect()->intended(Filament::getUrl());
            });
    }
}
