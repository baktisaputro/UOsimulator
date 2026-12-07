<?php

namespace App\Console\Commands;

use App\Support\AccountSignals;
use Illuminate\Console\Command;

/** PRD §4.9 B2: evaluasi harian sinyal akun dipakai bersama (hanya pesan, tanpa penegakan). */
class EvaluateSharing extends Command
{
    protected $signature = 'uo:evaluasi-berbagi';

    protected $description = 'Evaluasi sinyal akun dipakai bersama dan kirim pesan ramah';

    public function handle(): int
    {
        [$new, $sent, $cleared] = AccountSignals::evaluate();
        $this->info("Akun ditandai baru: $new; pesan dikirim: $sent; tanda dihapus: $cleared.");

        return self::SUCCESS;
    }
}
