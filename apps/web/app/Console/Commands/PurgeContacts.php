<?php

namespace App\Console\Commands;

use App\Support\Contributor;
use Illuminate\Console\Command;

/** PRD §4.5 langkah 10: retensi kontak pemohon kontributor. Dijalankan harian (cron hosting). */
class PurgeContacts extends Command
{
    protected $signature = 'uo:hapus-kontak';

    protected $description = 'Hapus email kontak & WhatsApp pemohon kontributor yang lewat masa simpan atau izinnya kedaluwarsa';

    public function handle(): int
    {
        $n = Contributor::purgeContacts();
        $this->info("kontak dihapus: $n permohonan");

        return self::SUCCESS;
    }
}
