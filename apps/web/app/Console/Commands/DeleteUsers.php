<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;

/**
 * Hapus akun mahasiswa berdasarkan email persis (mis. akun uji). Riwayat, enrolment, sesi aktif,
 * dan permintaan ikut terhapus (cascade). Akun admin/penyusun tidak pernah dihapus lewat perintah ini.
 */
class DeleteUsers extends Command
{
    protected $signature = 'uo:hapus-akun {email* : Email persis akun yang dihapus}';

    protected $description = 'Hapus akun mahasiswa berdasarkan email persis (hanya peran mahasiswa)';

    public function handle(): int
    {
        $fail = 0;
        foreach ($this->argument('email') as $email) {
            $u = User::where('email', strtolower(trim($email)))->first();
            if (! $u) {
                $this->warn("tidak ada: {$email}");

                continue;
            }
            if ($u->role !== 'mahasiswa') {
                $this->error("DITOLAK: {$email} berperan {$u->role}; turunkan dulu ke mahasiswa bila memang ingin dihapus");
                $fail++;

                continue;
            }
            $n = $u->attempts()->count();
            $u->delete();
            $this->info("dihapus: {$email} (beserta {$n} sesi)");
        }

        return $fail ? self::FAILURE : self::SUCCESS;
    }
}
