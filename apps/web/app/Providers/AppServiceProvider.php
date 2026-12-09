<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Login/keluar panel mengikuti alur situs: tujuan setelah login sama (App\Support\Landing), keluar ke /masuk.
        $this->app->bind(\Filament\Auth\Http\Responses\Contracts\LoginResponse::class, \App\Http\Responses\PanelLoginResponse::class);
        $this->app->bind(\Filament\Auth\Http\Responses\Contracts\LogoutResponse::class, \App\Http\Responses\PanelLogoutResponse::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Panel dipakai kontributor dari HP: tabel jadi daftar bertumpuk di layar sempit, bukan tabel lebar yang terpotong.
        \Filament\Tables\Table::configureUsing(fn (\Filament\Tables\Table $table) => $table->stackedOnMobile());

        // PRD §4.10: salin kode tipe, kunci duplikat, dan kedaluwarsa dari muatan notifikasi ke kolomnya (untuk kueri).
        \Illuminate\Notifications\DatabaseNotification::creating(function ($n) {
            $d = $n->data ?? [];
            if (! empty($d['type_code'])) {
                $n->type_code = $d['type_code'];
                $n->dedupe_key = $d['dedupe_key'] ?? null;
                $n->expires_at = isset($d['expires_at']) ? \Illuminate\Support\Carbon::parse($d['expires_at']) : null;
            }
        });
        // PRD §4.9 E: masuk tercatat di audit log (tanpa IP).
        \Illuminate\Support\Facades\Event::listen(\Illuminate\Auth\Events\Login::class, function ($e) {
            if ($e->user instanceof \App\Models\User) {
                \App\Models\QuestionAudit::create(['user_id' => $e->user->id, 'user_name' => $e->user->name, 'action' => 'keamanan', 'note' => 'Masuk'.($e->remember ? ' (ingat saya)' : '')]);
            }
        });
        // Log pengiriman email (tanpa isi pesan).
        $log = function ($e, string $status) {
            if ($e->channel !== 'mail' || ! $e->notification instanceof \App\Notifications\UserNotice) {
                return;
            }
            \Illuminate\Support\Facades\DB::table('notification_deliveries')->insert([
                'notification_id' => $e->notification->id, 'user_id' => $e->notifiable->id ?? null, 'type_code' => $e->notification->typeCode,
                'channel' => 'mail', 'status' => $status, 'error' => $status === 'gagal' ? mb_substr((string) (($e->data['exception'] ?? null)?->getMessage() ?? ''), 0, 255) : null, 'sent_at' => now(),
            ]);
        };
        \Illuminate\Support\Facades\Event::listen(\Illuminate\Notifications\Events\NotificationSent::class, fn ($e) => $log($e, 'terkirim'));
        \Illuminate\Support\Facades\Event::listen(\Illuminate\Notifications\Events\NotificationFailed::class, fn ($e) => $log($e, 'gagal'));
    }
}
