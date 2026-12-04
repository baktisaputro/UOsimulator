<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;

/** Ubah peran akun yang sudah terdaftar (mis. menjadikan admin pertama). Tidak menyentuh password. */
class SetUserRole extends Command
{
    protected $signature = 'uo:role {email} {role : mahasiswa|penyusun|admin}';

    protected $description = 'Atur peran akun: mahasiswa, penyusun, atau admin';

    public function handle(): int
    {
        $role = $this->argument('role');
        if (! array_key_exists($role, User::ROLES)) {
            $this->error('Peran harus salah satu dari: '.implode(', ', array_keys(User::ROLES)));

            return self::FAILURE;
        }
        $user = User::where('email', $this->argument('email'))->first();
        if (! $user) {
            $this->error('Akun tidak ditemukan. Minta pemiliknya mendaftar dulu lewat /daftar.');

            return self::FAILURE;
        }
        $user->forceFill(['role' => $role])->save();
        $this->info("{$user->email} sekarang: ".User::ROLES[$role]);

        return self::SUCCESS;
    }
}
