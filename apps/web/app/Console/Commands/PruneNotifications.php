<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/** PRD §4.10: hapus notifikasi kedaluwarsa dan yang sudah dibaca lebih lama dari batas simpan. Dijalankan cron harian. */
class PruneNotifications extends Command
{
    protected $signature = 'uo:rapikan-notifikasi';

    protected $description = 'Hapus notifikasi kedaluwarsa dan notifikasi lama yang sudah dibaca';

    public function handle(): int
    {
        $a = DB::table('notifications')->whereNotNull('expires_at')->where('expires_at', '<', now())->delete();
        $b = DB::table('notifications')->whereNotNull('read_at')->where('read_at', '<', now()->subDays(config('notifikasi.keep_read_days')))->delete();
        $c = DB::table('notification_deliveries')->where('sent_at', '<', now()->subDays(180))->delete();
        $this->info("Notifikasi dihapus: $a kedaluwarsa, $b lama; log pengiriman: $c.");

        return self::SUCCESS;
    }
}
