<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// PRD §4.5: retensi kontak pemohon kontributor. Di hosting dijalankan lewat cron harian (deploy/harian.sh).
\Illuminate\Support\Facades\Schedule::command('uo:hapus-kontak')->daily();
\Illuminate\Support\Facades\Schedule::command('uo:rapikan-notifikasi')->daily();
\Illuminate\Support\Facades\Schedule::command('uo:evaluasi-berbagi')->daily();
